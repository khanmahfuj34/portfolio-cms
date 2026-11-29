<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Services\CloudinaryProfilePhotoService;
use Cloudinary\Api\ApiResponse;
use Cloudinary\Api\Exception\ApiError;
use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class CloudinaryProfilePhotoServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.cloudinary', [
            'cloud_name' => 'demo-cloud',
            'api_key' => 'demo-key-secret-value',
            'api_secret' => 'super-secret-api-secret-value',
            'upload_folder' => 'portfolio-cms',
        ]);
    }

    public function test_upload_stores_image_in_portfolio_scoped_folder_and_returns_metadata(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 42;

        $file = UploadedFile::fake()->create('my-headshot.jpg', 120, 'image/jpeg');

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('upload')
            ->once()
            ->withArgs(function (string $path, array $options) use ($file): bool {
                $this->assertSame($file->getRealPath(), $path);
                $this->assertSame('image', $options['resource_type']);
                $this->assertSame('upload', $options['type']);
                $this->assertSame('portfolio-cms/portfolios/42/profile', $options['folder']);
                $this->assertStringStartsWith('avatar-', $options['public_id']);
                $this->assertFalse($options['use_filename']);
                $this->assertFalse($options['unique_filename']);
                $this->assertTrue($options['discard_original_filename']);
                $this->assertFalse($options['overwrite']);
                $this->assertSame(['jpg', 'jpeg', 'png', 'webp'], $options['allowed_formats']);
                $this->assertSame(800, $options['transformation']['width']);
                $this->assertSame(800, $options['transformation']['height']);
                $this->assertSame('limit', $options['transformation']['crop']);

                return true;
            })
            ->andReturn(new ApiResponse([
                'public_id' => 'portfolio-cms/portfolios/42/profile/avatar-uuid-123',
                'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000000/portfolio-cms/portfolios/42/profile/avatar-uuid-123.jpg',
                'format' => 'jpg',
                'width' => 640,
                'height' => 640,
                'bytes' => 45120,
                'version' => 1700000000,
            ], []));

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->once()->andReturn($uploadApi);

        $service = new CloudinaryProfilePhotoService($client);
        $result = $service->upload($portfolio, $file);

        $this->assertSame([
            'public_id' => 'portfolio-cms/portfolios/42/profile/avatar-uuid-123',
            'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000000/portfolio-cms/portfolios/42/profile/avatar-uuid-123.jpg',
            'format' => 'jpg',
            'width' => 640,
            'height' => 640,
            'bytes' => 45120,
            'version' => 1700000000,
        ], $result);
    }

    public function test_upload_failure_logs_sanitized_error_and_throws_runtime_exception(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 42;

        $file = UploadedFile::fake()->create('avatar.png', 100, 'image/png');

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('upload')
            ->once()
            ->andThrow(new ApiError('Auth failed with key super-secret-api-secret-value'));

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->once()->andReturn($uploadApi);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $this->assertSame('Cloudinary profile photo upload failed.', $message);
                $this->assertSame(42, $context['portfolio_id']);
                $this->assertStringNotContainsString('super-secret-api-secret-value', $context['error']);
                $this->assertStringContainsString('[REDACTED]', $context['error']);

                return true;
            });

        $service = new CloudinaryProfilePhotoService($client);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to upload profile photo right now. Please try again later.');

        $service->upload($portfolio, $file);
    }

    public function test_upload_rejects_invalid_or_insecure_metadata_response(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 42;

        $file = UploadedFile::fake()->create('avatar.webp', 80, 'image/webp');

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('upload')
            ->once()
            ->andReturn(new ApiResponse([
                'public_id' => 'portfolio-cms/portfolios/42/profile/avatar-uuid-123',
                'secure_url' => 'http://insecure.cloudinary.test/avatar.webp',
            ], []));

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->once()->andReturn($uploadApi);

        Log::shouldReceive('error')->once();

        $service = new CloudinaryProfilePhotoService($client);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cloudinary returned invalid profile photo metadata.');

        $service->upload($portfolio, $file);
    }

    public function test_delete_handles_successful_deletion_and_missing_or_not_found_public_ids(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 15;

        $ownedPublicId = 'portfolio-cms/portfolios/15/profile/avatar-existing';

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('destroy')
            ->once()
            ->with($ownedPublicId, [
                'resource_type' => 'image',
                'type' => 'upload',
                'invalidate' => true,
            ])
            ->andReturn(new ApiResponse(['result' => 'ok'], []));

        $uploadApi->shouldReceive('destroy')
            ->once()
            ->with('portfolio-cms/portfolios/15/profile/avatar-gone', Mockery::any())
            ->andReturn(new ApiResponse(['result' => 'not found'], []));

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->twice()->andReturn($uploadApi);

        Log::shouldReceive('info')->once();

        $service = new CloudinaryProfilePhotoService($client);

        // Null/empty public IDs return false cleanly without hitting Cloudinary
        $this->assertFalse($service->delete($portfolio, null));
        $this->assertFalse($service->delete($portfolio, '   '));

        // Owned asset deleted successfully
        $this->assertTrue($service->delete($portfolio, $ownedPublicId));

        // Not-found asset handled gracefully
        $this->assertFalse($service->delete($portfolio, 'portfolio-cms/portfolios/15/profile/avatar-gone'));
    }

    public function test_delete_rejects_unowned_or_cross_portfolio_public_id(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 15;

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldNotReceive('uploadApi');

        Log::shouldReceive('warning')->once();

        $service = new CloudinaryProfilePhotoService($client);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The specified profile photo does not belong to this portfolio.');

        $service->delete($portfolio, 'portfolio-cms/portfolios/999/profile/avatar-someone-else');
    }

    public function test_delete_failure_logs_error_and_throws_runtime_exception(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 15;

        $ownedPublicId = 'portfolio-cms/portfolios/15/profile/avatar-existing';

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('destroy')
            ->once()
            ->andThrow(new ApiError('Cloudinary destroy error'));

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->once()->andReturn($uploadApi);

        Log::shouldReceive('error')->once();

        $service = new CloudinaryProfilePhotoService($client);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to delete profile photo from storage right now.');

        $service->delete($portfolio, $ownedPublicId);
    }

    public function test_replace_uploads_persists_then_deletes_previous_asset(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 77;

        $oldPublicId = 'portfolio-cms/portfolios/77/profile/avatar-old';
        $newPublicId = 'portfolio-cms/portfolios/77/profile/avatar-new';
        $newUrl = 'https://res.cloudinary.com/demo-cloud/image/upload/v1/portfolio-cms/portfolios/77/profile/avatar-new.jpg';

        $file = UploadedFile::fake()->create('new-avatar.jpg', 90, 'image/jpeg');

        $events = [];

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('upload')
            ->once()
            ->andReturnUsing(function () use (&$events, $newPublicId, $newUrl) {
                $events[] = 'uploaded';

                return new ApiResponse([
                    'public_id' => $newPublicId,
                    'secure_url' => $newUrl,
                    'format' => 'jpg',
                ], []);
            });

        $uploadApi->shouldReceive('destroy')
            ->once()
            ->with($oldPublicId, Mockery::any())
            ->andReturnUsing(function () use (&$events) {
                $events[] = 'deleted_old';

                return new ApiResponse(['result' => 'ok'], []);
            });

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->twice()->andReturn($uploadApi);

        $service = new CloudinaryProfilePhotoService($client);

        $result = $service->replace(
            $portfolio,
            $file,
            $oldPublicId,
            function (array $uploaded) use (&$events, $newPublicId): void {
                $this->assertSame($newPublicId, $uploaded['public_id']);
                $events[] = 'persisted_db';
            }
        );

        $this->assertSame(['uploaded', 'persisted_db', 'deleted_old'], $events);
        $this->assertSame($newPublicId, $result['public_id']);
        $this->assertSame($newUrl, $result['secure_url']);
    }

    public function test_replace_preserves_existing_asset_when_new_upload_fails(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 77;

        $oldPublicId = 'portfolio-cms/portfolios/77/profile/avatar-old';
        $file = UploadedFile::fake()->create('broken.jpg', 50, 'image/jpeg');

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('upload')->once()->andThrow(new ApiError('Network timeout'));
        $uploadApi->shouldNotReceive('destroy');

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->once()->andReturn($uploadApi);

        Log::shouldReceive('error')->once();

        $service = new CloudinaryProfilePhotoService($client);
        $persistedCalled = false;

        try {
            $service->replace($portfolio, $file, $oldPublicId, function () use (&$persistedCalled): void {
                $persistedCalled = true;
            });
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            $this->assertFalse($persistedCalled);
        }
    }

    public function test_replace_rolls_back_new_upload_and_preserves_old_asset_if_persistence_fails(): void
    {
        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 77;

        $oldPublicId = 'portfolio-cms/portfolios/77/profile/avatar-old';
        $newPublicId = 'portfolio-cms/portfolios/77/profile/avatar-new';
        $newUrl = 'https://res.cloudinary.com/demo-cloud/image/upload/v1/portfolio-cms/portfolios/77/profile/avatar-new.jpg';

        $file = UploadedFile::fake()->create('new-avatar.jpg', 90, 'image/jpeg');

        $uploadApi = Mockery::mock(UploadApi::class);
        $uploadApi->shouldReceive('upload')
            ->once()
            ->andReturn(new ApiResponse([
                'public_id' => $newPublicId,
                'secure_url' => $newUrl,
            ], []));

        // Should delete the newly uploaded orphaned asset, NOT the old asset
        $uploadApi->shouldReceive('destroy')
            ->once()
            ->with($newPublicId, Mockery::any())
            ->andReturn(new ApiResponse(['result' => 'ok'], []));

        $uploadApi->shouldNotReceive('destroy')
            ->with($oldPublicId, Mockery::any());

        $client = Mockery::mock(Cloudinary::class);
        $client->shouldReceive('uploadApi')->twice()->andReturn($uploadApi);

        $service = new CloudinaryProfilePhotoService($client);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database write failed');

        $service->replace($portfolio, $file, $oldPublicId, function (): void {
            throw new RuntimeException('Database write failed');
        });
    }

    public function test_missing_cloudinary_configuration_throws_clear_exception(): void
    {
        config()->set('services.cloudinary', [
            'cloud_name' => '',
            'api_key' => '',
            'api_secret' => '',
            'upload_folder' => 'portfolio-cms',
        ]);

        $portfolio = new Portfolio(['name' => 'Dev Portfolio', 'slug' => 'dev-portfolio']);
        $portfolio->id = 5;

        $file = UploadedFile::fake()->create('avatar.jpg', 50, 'image/jpeg');

        Log::shouldReceive('error')->once();

        $service = new CloudinaryProfilePhotoService();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cloudinary profile photo service is not configured.');

        $service->upload($portfolio, $file);
    }
}
