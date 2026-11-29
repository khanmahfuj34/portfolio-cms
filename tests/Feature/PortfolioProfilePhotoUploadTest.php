<?php

namespace Tests\Feature;

use App\Enums\ThemeStatus;
use App\Models\Portfolio;
use App\Models\Theme;
use App\Models\User;
use App\Services\CloudinaryProfilePhotoService;
use App\Services\PortfolioPreviewService;
use App\Services\PortfolioService;
use App\Services\PortfolioThemeResolver;
use App\Services\ThemeApplicationService;
use App\Services\ThemePublishingService;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PortfolioProfilePhotoUploadTest extends TestCase
{
    use DatabaseTransactions;

    private User $ownerA;
    private User $ownerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerA = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->ownerB = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_profile_photo_field_is_placed_immediately_before_location_with_guidance(): void
    {
        $createRes = $this->actingAs($this->ownerA, 'admin')
            ->get(route('dashboard.portfolios.create'));

        $createRes->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="profile_photo"', false)
            ->assertSee('Allowed formats:')
            ->assertSee('JPG, JPEG, PNG, WebP')
            ->assertSee('Maximum file size:')
            ->assertSee('5 MB')
            ->assertSee('Recommended dimensions:')
            ->assertSee('800')
            ->assertSee('1:1 (Square)')
            ->assertSee('Images are automatically optimized for profile display.');

        $html = $createRes->getContent();
        $emailPos = strpos($html, 'id="owner-email-input"');
        $photoPos = strpos($html, 'id="owner-profile-photo-input"');
        $locationPos = strpos($html, 'id="owner-location-input"');

        $this->assertIsInt($emailPos);
        $this->assertIsInt($photoPos);
        $this->assertIsInt($locationPos);
        $this->assertGreaterThan($emailPos, $photoPos);
        $this->assertLessThan($locationPos, $photoPos);
    }

    public function test_individual_admin_can_create_portfolio_with_non_square_image_via_cloudinary(): void
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAIAAAB7QOjdAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('portrait-non-square.png', $pngBytes);

        $mockPhotoService = Mockery::mock(CloudinaryProfilePhotoService::class);
        $mockPhotoService->shouldReceive('upload')
            ->once()
            ->withArgs(function (Portfolio $portfolio, UploadedFile $uploaded): bool {
                $this->assertNotNull($portfolio->id);
                $this->assertSame('portrait-non-square.png', $uploaded->getClientOriginalName());

                return true;
            })
            ->andReturn([
                'public_id' => 'portfolio-cms/portfolios/100/profile/avatar-new',
                'secure_url' => 'https://res.cloudinary.com/demo/image/upload/v1/portfolio-cms/portfolios/100/profile/avatar-new.png',
                'format' => 'png',
                'width' => 800,
                'height' => 400,
                'bytes' => 1024,
                'version' => 1,
            ]);

        $this->app->instance(CloudinaryProfilePhotoService::class, $mockPhotoService);

        $slug = 'photo-create-' . uniqid();

        $response = $this->actingAs($this->ownerA, 'admin')
            ->post(route('dashboard.portfolios.store'), [
                'name' => 'Visual Studio',
                'slug' => $slug,
                'full_name' => 'Amina Rahman',
                'location' => 'Dhaka',
                'profile_photo' => $file,
                'nav_items' => [
                    [
                        'label' => 'Home',
                        'type' => 'section',
                        'section_key' => 'home',
                        'sort_order' => 1,
                        'is_visible' => true,
                    ],
                ],
            ]);

        $response->assertRedirect(route('dashboard.portfolios.index'));

        $portfolio = Portfolio::with('profile')->where('slug', $slug)->firstOrFail();
        $this->assertSame(
            'https://res.cloudinary.com/demo/image/upload/v1/portfolio-cms/portfolios/100/profile/avatar-new.png',
            $portfolio->profile->profile_photo_path
        );
        $this->assertSame(
            'portfolio-cms/portfolios/100/profile/avatar-new',
            $portfolio->profile->profile_photo_public_id
        );
    }

    public function test_edit_form_shows_saved_photo_and_allows_replacement_and_removal(): void
    {
        $portfolio = app(PortfolioService::class)->create(
            $this->ownerA,
            ['name' => 'Editable Portfolio', 'slug' => 'edit-photo-' . uniqid()],
            ['full_name' => 'Tariq Hasan'],
            [['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true]]
        );

        $oldPublicId = "portfolio-cms/portfolios/{$portfolio->id}/profile/avatar-old";
        $oldUrl = "https://res.cloudinary.com/demo/image/upload/v1/{$oldPublicId}.png";

        $portfolio->profile->update([
            'profile_photo_path' => $oldUrl,
            'profile_photo_public_id' => $oldPublicId,
        ]);

        // 1. Edit view shows existing saved image preview and remove checkbox
        $this->actingAs($this->ownerA, 'admin')
            ->get(route('dashboard.portfolios.edit', $portfolio))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee($oldUrl, false)
            ->assertSee('name="remove_profile_photo"', false)
            ->assertSee('Replace photo');

        // 2. Replace photo: uploads new, saves DB, deletes old
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $newFile = UploadedFile::fake()->createWithContent('replacement.png', $pngBytes);
        $newPublicId = "portfolio-cms/portfolios/{$portfolio->id}/profile/avatar-replacement";
        $newUrl = "https://res.cloudinary.com/demo/image/upload/v2/{$newPublicId}.png";

        $mockPhotoService = Mockery::mock(CloudinaryProfilePhotoService::class);
        $mockPhotoService->shouldReceive('upload')
            ->once()
            ->andReturn([
                'public_id' => $newPublicId,
                'secure_url' => $newUrl,
                'format' => 'png',
                'width' => 1,
                'height' => 1,
                'bytes' => 100,
                'version' => 2,
            ]);
        $mockPhotoService->shouldReceive('delete')
            ->once()
            ->withArgs(fn (Portfolio $p, ?string $id): bool => $p->id === $portfolio->id && $id === $oldPublicId)
            ->andReturnTrue();
        $mockPhotoService->shouldReceive('delete')
            ->once()
            ->withArgs(fn (Portfolio $p, ?string $id): bool => $p->id === $portfolio->id && $id === $newPublicId)
            ->andReturnTrue();

        $this->app->instance(CloudinaryProfilePhotoService::class, $mockPhotoService);

        $this->actingAs($this->ownerA, 'admin')
            ->put(route('dashboard.portfolios.update', $portfolio), [
                'name' => $portfolio->name,
                'slug' => $portfolio->slug,
                'full_name' => 'Tariq Hasan',
                'profile_photo' => $newFile,
            ])
            ->assertRedirect(route('dashboard.portfolios.edit', $portfolio));

        $portfolio->refresh();
        $this->assertSame($newUrl, $portfolio->profile->profile_photo_path);
        $this->assertSame($newPublicId, $portfolio->profile->profile_photo_public_id);

        // 3. Remove photo clears DB and deletes current public ID
        $this->actingAs($this->ownerA, 'admin')
            ->put(route('dashboard.portfolios.update', $portfolio), [
                'name' => $portfolio->name,
                'slug' => $portfolio->slug,
                'full_name' => 'Tariq Hasan',
                'remove_profile_photo' => '1',
            ])
            ->assertRedirect(route('dashboard.portfolios.edit', $portfolio));

        $portfolio->refresh();
        $this->assertNull($portfolio->profile->profile_photo_path);
        $this->assertNull($portfolio->profile->profile_photo_public_id);
    }

    public function test_validation_rejects_svg_and_oversized_images_and_preserves_old_asset_on_upload_failure(): void
    {
        $portfolio = app(PortfolioService::class)->create(
            $this->ownerA,
            ['name' => 'Validation Site', 'slug' => 'val-photo-' . uniqid()],
            ['full_name' => 'Nadia Islam'],
            [['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true]]
        );

        $existingId = "portfolio-cms/portfolios/{$portfolio->id}/profile/avatar-keep";
        $existingUrl = "https://res.cloudinary.com/demo/image/upload/v1/{$existingId}.png";
        $portfolio->profile->update([
            'profile_photo_path' => $existingUrl,
            'profile_photo_public_id' => $existingId,
        ]);

        // Reject SVG
        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->ownerA, 'admin')
            ->from(route('dashboard.portfolios.edit', $portfolio))
            ->put(route('dashboard.portfolios.update', $portfolio), [
                'name' => $portfolio->name,
                'slug' => $portfolio->slug,
                'full_name' => 'Nadia Islam',
                'profile_photo' => $svg,
            ])
            ->assertRedirect(route('dashboard.portfolios.edit', $portfolio))
            ->assertSessionHasErrors('profile_photo');

        // Reject > 5 MB
        $tooLarge = UploadedFile::fake()->create('huge.png', 5121, 'image/png');
        $this->actingAs($this->ownerA, 'admin')
            ->put(route('dashboard.portfolios.update', $portfolio), [
                'name' => $portfolio->name,
                'slug' => $portfolio->slug,
                'full_name' => 'Nadia Islam',
                'profile_photo' => $tooLarge,
            ])
            ->assertSessionHasErrors('profile_photo');

        // Upload failure keeps existing image untouched
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $validPng = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);

        $failingMock = Mockery::mock(CloudinaryProfilePhotoService::class);
        $failingMock->shouldReceive('upload')->once()->andThrow(new RuntimeException('Upload failed'));
        $failingMock->shouldNotReceive('delete');
        $this->app->instance(CloudinaryProfilePhotoService::class, $failingMock);

        $this->actingAs($this->ownerA, 'admin')
            ->from(route('dashboard.portfolios.edit', $portfolio))
            ->put(route('dashboard.portfolios.update', $portfolio), [
                'name' => $portfolio->name,
                'slug' => $portfolio->slug,
                'full_name' => 'Nadia Islam',
                'profile_photo' => $validPng,
            ])
            ->assertRedirect(route('dashboard.portfolios.edit', $portfolio))
            ->assertSessionHasErrors('profile_photo');

        $portfolio->refresh();
        $this->assertSame($existingUrl, $portfolio->profile->profile_photo_path);
        $this->assertSame($existingId, $portfolio->profile->profile_photo_public_id);

        // Another admin cannot mutate ownerA's portfolio photo
        $this->actingAs($this->ownerB, 'admin')
            ->put(route('dashboard.portfolios.update', $portfolio), [
                'name' => 'Hijacked',
                'slug' => $portfolio->slug,
                'full_name' => 'Attacker',
                'remove_profile_photo' => '1',
            ])
            ->assertForbidden();
    }

    public function test_public_themes_and_previews_render_cloudinary_legacy_and_fallback_profile_photos(): void
    {
        $portfolioService = app(PortfolioService::class);
        $previewService = app(PortfolioPreviewService::class);
        $applicationService = app(ThemeApplicationService::class);

        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $existingTheme = Theme::where('theme_key', PortfolioThemeResolver::RIFAH_MODERN_KEY)->first();
        if ($existingTheme) {
            $rifahTheme = $existingTheme->status === ThemeStatus::Published
                ? $existingTheme
                : app(ThemePublishingService::class)->publish($existingTheme, $superAdmin);
        } else {
            $draftTheme = app(ThemeService::class)->create([
                'name' => 'Rifah Modern',
                'slug' => 'rifah-modern',
                'theme_key' => 'rifah-modern',
                'description' => 'Modern developer theme',
                'category' => 'Developer Portfolio',
                'version' => '1.0.0',
            ], $superAdmin);
            $rifahTheme = app(ThemePublishingService::class)->publish($draftTheme, $superAdmin);
        }

        // 1. Default theme: Cloudinary secure URL renders cleanly without exposing public_id
        $defaultPortfolio = $portfolioService->publish($portfolioService->create(
            $this->ownerA,
            ['name' => 'Default Photo Portfolio', 'slug' => 'def-photo-' . uniqid()],
            ['full_name' => 'Nadia Karim', 'location' => 'Dhaka'],
            [['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true]]
        ));
        $cloudinaryUrl = 'https://res.cloudinary.com/demo/image/upload/v1700000000/portfolio-cms/portfolios/1/profile/avatar-123.webp';
        $cloudinaryPublicId = 'internal-only-public-id-xyz';
        $defaultPortfolio->profile->update([
            'profile_photo_path' => $cloudinaryUrl,
            'profile_photo_public_id' => $cloudinaryPublicId,
        ]);

        $this->get("http://{$defaultPortfolio->primaryDomain->domain}/")
            ->assertOk()
            ->assertViewIs(PortfolioThemeResolver::DEFAULT_VIEW)
            ->assertSee('data-portfolio-avatar', false)
            ->assertSee($cloudinaryUrl, false)
            ->assertSee('object-cover', false)
            ->assertDontSee($cloudinaryPublicId);

        // 2. Default theme fallback when photo absent
        $defaultPortfolio->profile->update(['profile_photo_path' => null, 'profile_photo_public_id' => null]);
        $this->get("http://{$defaultPortfolio->primaryDomain->domain}/")
            ->assertOk()
            ->assertDontSee('data-portfolio-avatar', false)
            ->assertDontSee('<img src=', false);

        // 3. Legacy relative path (without public_id) renders in Default and Rifah Modern
        $defaultPortfolio->profile->update(['profile_photo_path' => 'avatars/legacy-avatar.jpg', 'profile_photo_public_id' => null]);
        $this->get("http://{$defaultPortfolio->primaryDomain->domain}/")
            ->assertOk()
            ->assertSee('storage/avatars/legacy-avatar.jpg', false);

        $applicationService->apply($rifahTheme, $defaultPortfolio, $this->ownerA);
        $this->get("http://{$defaultPortfolio->primaryDomain->domain}/")
            ->assertOk()
            ->assertViewIs('portfolio-themes.rifah-modern.index')
            ->assertSee('storage/avatars/legacy-avatar.jpg', false);

        // 4. Rifah Modern with Cloudinary URL + Draft preview + Theme preview
        $draftPortfolio = $portfolioService->create(
            $this->ownerA,
            ['name' => 'Draft Photo Portfolio', 'slug' => 'draft-photo-' . uniqid()],
            ['full_name' => 'Nadia Karim'],
            [['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true]]
        );
        $draftPortfolio->profile->update([
            'profile_photo_path' => $cloudinaryUrl,
            'profile_photo_public_id' => $cloudinaryPublicId,
        ]);

        // Default theme draft preview displays photo and has no upload input
        $defaultPreviewUrl = $previewService->generatePreviewUrl($draftPortfolio, $this->ownerA);
        $this->get($defaultPreviewUrl)
            ->assertOk()
            ->assertViewIs(PortfolioThemeResolver::DEFAULT_VIEW)
            ->assertSee($cloudinaryUrl, false)
            ->assertDontSee('name="profile_photo"', false);

        // Rifah Modern draft preview & Admin theme gallery preview display photo with no upload input
        $applicationService->apply($rifahTheme, $draftPortfolio, $this->ownerA);
        $rifahPreviewUrl = $previewService->generatePreviewUrl($draftPortfolio, $this->ownerA);
        $this->get($rifahPreviewUrl)
            ->assertOk()
            ->assertViewIs('portfolio-themes.rifah-modern.index')
            ->assertSee($cloudinaryUrl, false)
            ->assertDontSee($cloudinaryPublicId)
            ->assertDontSee('name="profile_photo"', false);

        $defaultPortfolio->profile->update(['profile_photo_path' => $cloudinaryUrl]);
        $previewPath = route('dashboard.themes.preview', ['theme' => $rifahTheme->id, 'portfolio' => $defaultPortfolio->id], false);
        $this->actingAs($this->ownerA, 'admin')
            ->get("http://localhost{$previewPath}")
            ->assertOk()
            ->assertSee($cloudinaryUrl, false)
            ->assertDontSee('name="profile_photo"', false);

        // 5. Unsafe URL schemes never render as image sources
        $draftPortfolio->profile->update(['profile_photo_path' => 'javascript:alert(1)']);
        $this->assertNull($draftPortfolio->profile->fresh()->photoUrl());
    }
}
