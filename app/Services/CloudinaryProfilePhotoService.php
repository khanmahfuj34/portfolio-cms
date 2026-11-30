<?php

namespace App\Services;

use App\Models\Portfolio;
use Cloudinary\Api\ApiResponse;
use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class CloudinaryProfilePhotoService
{
    /**
     * Allowed image formats enforced at Cloudinary upload time.
     *
     * @var array<int, string>
     */
    public const ALLOWED_FORMATS = ['jpg', 'jpeg', 'png', 'webp'];

    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'webp'];

    public const MAX_FILE_SIZE_KB = 5120;

    private const MAX_WIDTH = 800;

    private const MAX_HEIGHT = 800;

    public function __construct(
        private ?Cloudinary $client = null,
    ) {}

    /**
     * Upload a portfolio-specific profile photo to Cloudinary under a scoped folder.
     *
     * @return array{
     *     public_id: string,
     *     secure_url: string,
     *     format: ?string,
     *     width: ?int,
     *     height: ?int,
     *     bytes: ?int,
     *     version: ?int,
     * }
     *
     * @throws InvalidArgumentException When portfolio or uploaded file is invalid.
     * @throws RuntimeException When Cloudinary is unconfigured or the upload fails.
     */
    public function upload(Portfolio $portfolio, UploadedFile $file): array
    {
        $this->assertPersistedPortfolio($portfolio);

        if (! $file->isValid()) {
            throw new InvalidArgumentException('The uploaded profile photo is invalid.');
        }

        $filePath = $file->getRealPath();
        if (! is_string($filePath) || $filePath === '' || ! is_readable($filePath)) {
            throw new InvalidArgumentException('The uploaded profile photo could not be read.');
        }

        $folder = $this->portfolioFolder($portfolio);
        $publicIdStem = 'avatar-' . Str::uuid()->toString();
        $uploadApi = $this->uploadApi();

        try {
            $response = $uploadApi->upload($filePath, [
                'resource_type' => 'image',
                'type' => 'upload',
                'folder' => $folder,
                'public_id' => $publicIdStem,
                'use_filename' => false,
                'unique_filename' => false,
                'discard_original_filename' => true,
                'overwrite' => false,
                'allowed_formats' => self::ALLOWED_FORMATS,
                'transformation' => [
                    'width' => self::MAX_WIDTH,
                    'height' => self::MAX_HEIGHT,
                    'crop' => 'limit',
                    'quality' => 'auto',
                ],
            ]);
        } catch (Throwable $exception) {
            Log::error('Cloudinary profile photo upload failed.', [
                'portfolio_id' => $portfolio->id,
                'folder' => $folder,
                'error' => $this->sanitizeErrorMessage($exception->getMessage()),
            ]);

            throw new RuntimeException(
                'Unable to upload profile photo right now. Please try again later.',
                0,
                $exception
            );
        }

        return $this->extractUploadMetadata($portfolio, $response);
    }

    /**
     * Delete a Cloudinary profile photo owned by the given portfolio.
     *
     * @throws InvalidArgumentException When the public_id does not belong to the portfolio.
     * @throws RuntimeException When the Cloudinary destroy operation fails.
     */
    public function delete(Portfolio $portfolio, ?string $publicId): bool
    {
        $this->assertPersistedPortfolio($portfolio);

        $normalized = trim((string) ($publicId ?? ''));
        if ($normalized === '') {
            return false;
        }

        if (! $this->isOwnedPublicId($portfolio, $normalized)) {
            Log::warning('Rejected Cloudinary deletion for unowned or malformed public ID.', [
                'portfolio_id' => $portfolio->id,
            ]);

            throw new InvalidArgumentException('The specified profile photo does not belong to this portfolio.');
        }

        $uploadApi = $this->uploadApi();

        try {
            $response = $uploadApi->destroy($normalized, [
                'resource_type' => 'image',
                'type' => 'upload',
                'invalidate' => true,
            ]);
        } catch (Throwable $exception) {
            Log::error('Cloudinary profile photo deletion failed.', [
                'portfolio_id' => $portfolio->id,
                'public_id' => $normalized,
                'error' => $this->sanitizeErrorMessage($exception->getMessage()),
            ]);

            throw new RuntimeException(
                'Unable to delete profile photo from storage right now.',
                0,
                $exception
            );
        }

        $result = is_array($response) || $response instanceof ApiResponse
            ? strtolower(trim((string) ($response['result'] ?? '')))
            : '';

        if ($result === 'ok') {
            return true;
        }

        if ($result === 'not found') {
            Log::info('Cloudinary profile photo was already absent during deletion.', [
                'portfolio_id' => $portfolio->id,
                'public_id' => $normalized,
            ]);

            return false;
        }

        Log::error('Cloudinary profile photo deletion returned an unexpected result.', [
            'portfolio_id' => $portfolio->id,
            'public_id' => $normalized,
            'result' => $result !== '' ? $result : 'empty',
        ]);

        throw new RuntimeException('Unable to confirm deletion of the previous profile photo.');
    }

    /**
     * Safely replace a portfolio profile photo:
     * 1. Upload the new asset first.
     * 2. Persist the new asset via $persistNewAsset (rolling back the new upload on failure).
     * 3. Delete the previous asset only after upload and persistence succeed.
     *
     * @param  callable(array{public_id: string, secure_url: string, format: ?string, width: ?int, height: ?int, bytes: ?int, version: ?int}): mixed  $persistNewAsset
     * @return array{
     *     public_id: string,
     *     secure_url: string,
     *     format: ?string,
     *     width: ?int,
     *     height: ?int,
     *     bytes: ?int,
     *     version: ?int,
     * }
     */
    public function replace(
        Portfolio $portfolio,
        UploadedFile $file,
        ?string $previousPublicId,
        callable $persistNewAsset,
    ): array {
        $uploaded = $this->upload($portfolio, $file);

        try {
            $persistNewAsset($uploaded);
        } catch (Throwable $exception) {
            try {
                $this->delete($portfolio, $uploaded['public_id']);
            } catch (Throwable $cleanupException) {
                Log::warning('Failed to roll back newly uploaded Cloudinary asset after persistence error.', [
                    'portfolio_id' => $portfolio->id,
                    'public_id' => $uploaded['public_id'],
                    'error' => $this->sanitizeErrorMessage($cleanupException->getMessage()),
                ]);
            }

            throw $exception;
        }

        $previous = trim((string) ($previousPublicId ?? ''));
        if ($previous !== '' && $previous !== $uploaded['public_id']) {
            $this->delete($portfolio, $previous);
        }

        return $uploaded;
    }

    /**
     * Build the deterministic Cloudinary folder path scoped to a single portfolio.
     */
    public function portfolioFolder(Portfolio $portfolio): string
    {
        $this->assertPersistedPortfolio($portfolio);

        return $this->baseFolder() . '/portfolios/' . $portfolio->id . '/profile';
    }

    /**
     * Verify that a Cloudinary public_id is well-formed and scoped to this portfolio's profile folder.
     */
    public function isOwnedPublicId(Portfolio $portfolio, string $publicId): bool
    {
        if (! $portfolio->exists && ! $portfolio->id) {
            return false;
        }

        $normalized = trim($publicId);
        if (
            $normalized === ''
            || preg_match('/[\r\n\x00\s]|\.\./', $normalized)
        ) {
            return false;
        }

        $expectedPrefix = $this->portfolioFolder($portfolio) . '/';

        return str_starts_with($normalized, $expectedPrefix)
            && strlen($normalized) > strlen($expectedPrefix);
    }

    /**
     * @return array{
     *     public_id: string,
     *     secure_url: string,
     *     format: ?string,
     *     width: ?int,
     *     height: ?int,
     *     bytes: ?int,
     *     version: ?int,
     * }
     */
    private function extractUploadMetadata(Portfolio $portfolio, mixed $response): array
    {
        $publicId = is_array($response) || $response instanceof ApiResponse
            ? trim((string) ($response['public_id'] ?? ''))
            : '';
        $secureUrl = is_array($response) || $response instanceof ApiResponse
            ? trim((string) ($response['secure_url'] ?? ''))
            : '';

        if (
            $publicId === ''
            || $secureUrl === ''
            || ! str_starts_with(strtolower($secureUrl), 'https://')
            || ! $this->isOwnedPublicId($portfolio, $publicId)
        ) {
            Log::error('Cloudinary upload returned incomplete or invalid asset metadata.', [
                'portfolio_id' => $portfolio->id,
            ]);

            throw new RuntimeException('Cloudinary returned invalid profile photo metadata.');
        }

        return [
            'public_id' => $publicId,
            'secure_url' => $secureUrl,
            'format' => isset($response['format']) && $response['format'] !== '' ? (string) $response['format'] : null,
            'width' => isset($response['width']) ? (int) $response['width'] : null,
            'height' => isset($response['height']) ? (int) $response['height'] : null,
            'bytes' => isset($response['bytes']) ? (int) $response['bytes'] : null,
            'version' => isset($response['version']) ? (int) $response['version'] : null,
        ];
    }

    private function uploadApi(): UploadApi
    {
        return $this->client()->uploadApi();
    }

    private function client(): Cloudinary
    {
        if ($this->client instanceof Cloudinary) {
            return $this->client;
        }

        $cloudName = trim((string) config('services.cloudinary.cloud_name', ''));
        $apiKey = trim((string) config('services.cloudinary.api_key', ''));
        $apiSecret = trim((string) config('services.cloudinary.api_secret', ''));

        if ($cloudName === '' || $apiKey === '' || $apiSecret === '') {
            Log::error('Cloudinary profile photo service is missing required credentials.');

            throw new RuntimeException('Cloudinary profile photo service is not configured.');
        }

        $this->client = new Cloudinary([
            'cloud' => [
                'cloud_name' => $cloudName,
                'api_key' => $apiKey,
                'api_secret' => $apiSecret,
            ],
            'url' => [
                'secure' => true,
            ],
        ]);

        return $this->client;
    }

    private function baseFolder(): string
    {
        $folder = trim((string) config('services.cloudinary.upload_folder', 'portfolio-cms'), '/');

        return $folder !== '' ? $folder : 'portfolio-cms';
    }

    private function assertPersistedPortfolio(Portfolio $portfolio): void
    {
        if (! $portfolio->id) {
            throw new InvalidArgumentException('Portfolio must be persisted before managing profile photos.');
        }
    }

    private function sanitizeErrorMessage(string $message): string
    {
        $secrets = array_filter([
            trim((string) config('services.cloudinary.api_secret', '')),
            trim((string) config('services.cloudinary.api_key', '')),
        ], fn (string $value) => $value !== '');

        if ($secrets !== []) {
            $message = str_replace($secrets, '[REDACTED]', $message);
        }

        return Str::limit(trim($message), 300);
    }
}
