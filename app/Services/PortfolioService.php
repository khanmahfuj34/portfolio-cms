<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\PortfolioProfile;
use App\Models\PortfolioProject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class PortfolioService
{
    public function __construct(
        private readonly PortfolioDomainService $domainService,
        private readonly ?PortfolioPreviewService $previewService = null,
        private readonly ?CloudinaryProfilePhotoService $photoService = null
    ) {}

    /**
     * Retrieve paginated portfolio listings and single-query aggregate stats,
     * optionally scoped to a specific Individual Admin owner.
     *
     * @return array{
     *     portfolios: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     stats: array<string, int>,
     *     search: string,
     *     status: ?string,
     * }
     */
    public function getListingData(
        ?User $owner = null,
        string $search = '',
        ?string $status = null,
        int $perPage = 10
    ): array {
        $search = trim($search);
        $baseQuery = $owner instanceof User ? $owner->portfolios() : Portfolio::query();

        $relations = $owner instanceof User
            ? ['profile', 'primaryDomain']
            : ['profile', 'user', 'primaryDomain'];

        $portfoliosQuery = (clone $baseQuery)
            ->with($relations)
            ->withCount('navItems');

        if ($search !== '') {
            $portfoliosQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('profile', function ($pq) use ($search): void {
                        $pq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('professional_title', 'like', "%{$search}%");
                    });
            });
        }

        if ($status && in_array($status, ['published', 'draft'], true)) {
            $portfoliosQuery->where('status', $status);
        }

        $portfolios = $portfoliosQuery
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $counts = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft")
            ->first();

        $stats = [
            'total' => (int) ($counts->total ?? 0),
            'published' => (int) ($counts->published ?? 0),
            'draft' => (int) ($counts->draft ?? 0),
        ];

        if ($owner instanceof User) {
            $stats['domains'] = (clone $baseQuery)->whereHas('primaryDomain')->count();
        } else {
            $stats['profiles'] = PortfolioProfile::count();
        }

        return compact('portfolios', 'stats', 'search', 'status');
    }

    /**
     * Atomically create a Portfolio, its associated Profile, Navbar items,
     * optional Skills/Projects, and default primary subdomain.
     *
     * @param User $admin Authenticated Super Admin creator
     * @param array $portfolioData Core portfolio attributes
     * @param array $profileData Owner profile attributes
     * @param array $navItemsData Submitted navigation links
     * @return Portfolio
     * @throws InvalidArgumentException|Throwable
     */
    public function create(
        User $admin,
        array $portfolioData,
        array $profileData,
        array $navItemsData,
        array $skillsData = [],
        array $projectsData = [],
        ?UploadedFile $profilePhoto = null
    ): Portfolio {
        // 1. Defensive Invariant Validation for Navbar Items
        $preparedNavItems = $this->validateAndPrepareNavItems($navItemsData);

        // 2. Enforce Portfolio Business Constraints
        // Always derive creator from authenticated Super Admin
        $portfolioData['user_id'] = $admin->id;
        // Business rule: Initial creation always forces draft status and null published_at
        $portfolioData['status'] = 'draft';
        $portfolioData['published_at'] = null;

        // 3. Atomic Multi-Table Transaction
        return DB::transaction(function () use (
            $admin,
            $portfolioData,
            $profileData,
            $preparedNavItems,
            $skillsData,
            $projectsData,
            $profilePhoto
        ) {
            // A. Create Portfolio belonging to authenticated Super Admin
            $portfolio = $admin->portfolios()->create($portfolioData);

            // B. Create Owner Profile linked via portfolio_id
            $profile = $portfolio->profile()->create($profileData);

            // C. Batch-create all validated Navbar items
            $portfolio->navItems()->createMany($preparedNavItems);

            // D. Batch-create validated Skills
            if (!empty($skillsData)) {
                $preparedSkills = $this->prepareSkills($skillsData);
                if (!empty($preparedSkills)) {
                    $portfolio->skills()->createMany($preparedSkills);
                }
            }

            // E. Create validated Projects
            if (!empty($projectsData)) {
                foreach ($projectsData as $projectItem) {
                    if (is_array($projectItem) && !empty($projectItem['title'])) {
                        $technologies = PortfolioProject::normalizeTechnologies($projectItem['technologies'] ?? []);
                        $portfolio->projects()->create([
                            'title' => trim((string) $projectItem['title']),
                            'description' => $projectItem['description'] ?? null,
                            'thumbnail' => $projectItem['thumbnail'] ?? null,
                            'live_url' => $projectItem['live_url'] ?? null,
                            'github_url' => $projectItem['github_url'] ?? null,
                            'technologies' => $technologies,
                            'is_featured' => !empty($projectItem['is_featured']),
                            'is_visible' => isset($projectItem['is_visible']) ? (bool) $projectItem['is_visible'] : true,
                            'sort_order' => (int) ($projectItem['sort_order'] ?? 0),
                        ]);
                    }
                }
            }

            // F. Create default verified primary local subdomain inside the same transaction
            $this->domainService->createDefaultSubdomain($portfolio);

            // G. Upload profile photo (if supplied) after portfolio ID is assigned; roll back upload on DB failure
            if ($profilePhoto instanceof UploadedFile) {
                $uploaded = $this->photoService()->upload($portfolio, $profilePhoto);

                try {
                    $profile->update([
                        'profile_photo_path' => $uploaded['secure_url'],
                        'profile_photo_public_id' => $uploaded['public_id'],
                    ]);
                } catch (Throwable $exception) {
                    $this->cleanupCloudinaryAssetQuietly($portfolio, $uploaded['public_id']);

                    throw $exception;
                }
            }

            return $portfolio;
        });
    }

    /**
     * Atomically update a Portfolio, its Profile, and sync its default subdomain if slug changed.
     *
     * @throws InvalidArgumentException|Throwable
     */
    public function update(
        Portfolio $portfolio,
        array $portfolioData,
        array $profileData,
        ?UploadedFile $profilePhoto = null,
        bool $removeProfilePhoto = false
    ): Portfolio {
        unset($portfolioData['user_id'], $portfolioData['status'], $portfolioData['published_at']);
        unset($profileData['profile_photo_path'], $profileData['profile_photo_public_id']);

        $portfolio->loadMissing('profile');
        $previousPublicId = trim((string) ($portfolio->profile?->profile_photo_public_id ?? ''));
        $uploaded = null;

        if ($profilePhoto instanceof UploadedFile) {
            $uploaded = $this->photoService()->upload($portfolio, $profilePhoto);
            $profileData['profile_photo_path'] = $uploaded['secure_url'];
            $profileData['profile_photo_public_id'] = $uploaded['public_id'];
        } elseif ($removeProfilePhoto) {
            $profileData['profile_photo_path'] = null;
            $profileData['profile_photo_public_id'] = null;
        }

        try {
            $updated = DB::transaction(function () use (
                $portfolio,
                $portfolioData,
                $profileData
            ): Portfolio {
                $slugChanged = array_key_exists('slug', $portfolioData)
                    && $portfolioData['slug'] !== $portfolio->slug;

                $portfolio->update($portfolioData);

                $portfolio->profile()->updateOrCreate(
                    ['portfolio_id' => $portfolio->id],
                    $profileData
                );

                if ($slugChanged) {
                    $this->domainService->syncDefaultSubdomain($portfolio, $portfolio->slug);
                }

                return $portfolio->refresh();
            });
        } catch (Throwable $exception) {
            if ($uploaded !== null) {
                $this->cleanupCloudinaryAssetQuietly($portfolio, $uploaded['public_id']);
            }

            throw $exception;
        }

        $newPublicId = $uploaded['public_id'] ?? null;
        if ($previousPublicId !== '' && ($uploaded !== null || $removeProfilePhoto) && $previousPublicId !== $newPublicId) {
            $this->cleanupCloudinaryAssetQuietly($portfolio, $previousPublicId);
        }

        return $updated;
    }

    /**
     * Atomically delete a Portfolio (related records cascade via database foreign keys).
     *
     * @throws Throwable
     */
    public function delete(Portfolio $portfolio): void
    {
        $portfolio->loadMissing('profile');
        $publicId = trim((string) ($portfolio->profile?->profile_photo_public_id ?? ''));

        DB::transaction(function () use ($portfolio): void {
            $portfolio->delete();
        });

        $this->previewService()->revokeAllForPortfolio($portfolio);

        if ($publicId !== '') {
            $this->cleanupCloudinaryAssetQuietly($portfolio, $publicId);
        }
    }

    /**
     * Defensively validate and prepare navigation items for persistence.
     *
     * @param array $navItemsData
     * @return array
     * @throws InvalidArgumentException
     */
    protected function validateAndPrepareNavItems(array $navItemsData): array
    {
        if (empty($navItemsData)) {
            throw new InvalidArgumentException('Navbar items array cannot be empty.');
        }

        $items = array_values($navItemsData);
        $totalItems = count($items);

        if ($totalItems > 10) {
            throw new InvalidArgumentException('Navbar items cannot exceed 10 items.');
        }

        $homeCount = 0;
        $sortOrders = [];
        $prepared = [];

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException("Navbar item at index {$index} must be an array.");
            }

            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                throw new InvalidArgumentException("Navbar item at index {$index} must have a label.");
            }

            $sortOrder = (int) ($item['sort_order'] ?? 0);
            if ($sortOrder < 1 || $sortOrder > 10) {
                throw new InvalidArgumentException("Navbar item '{$label}' has invalid sort order {$sortOrder}.");
            }
            $sortOrders[] = $sortOrder;

            // Destination extraction and normalization
            $sectionKey = filled($item['section_key'] ?? null) ? trim((string) $item['section_key']) : null;
            $url = filled($item['url'] ?? null) ? trim((string) $item['url']) : null;

            // Enforce mutual exclusivity: exactly one destination must be present
            if (($sectionKey === null && $url === null) || ($sectionKey !== null && $url !== null)) {
                throw new InvalidArgumentException("Navbar item '{$label}' must provide exactly one destination.");
            }

            // Home Item Integrity
            $isHomeLabel = strcasecmp($label, 'Home') === 0;
            $isHomeSection = ($sectionKey === 'home');

            if ($isHomeLabel || $isHomeSection) {
                $homeCount++;

                if (! $isHomeLabel) {
                    throw new InvalidArgumentException("The Home navbar item must have label 'Home'.");
                }

                if ($url !== null) {
                    throw new InvalidArgumentException('The Home navbar item cannot use an external URL destination.');
                }

                if ($sectionKey !== 'home') {
                    throw new InvalidArgumentException("The Home navbar item must use section key 'home'.");
                }

                if ($sortOrder !== 1) {
                    throw new InvalidArgumentException('The Home navbar item must have sort order 1.');
                }
            }

            // Prepare record (UI-only 'type' field is discarded)
            $prepared[] = [
                'label' => $label,
                'section_key' => $sectionKey,
                'url' => $url,
                'sort_order' => $sortOrder,
                'is_visible' => filter_var($item['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        // Exactly one Home item invariant
        if ($homeCount !== 1) {
            throw new InvalidArgumentException("Exactly one Home navbar item is required. Found: {$homeCount}.");
        }

        // Sort orders must be unique
        if (count(array_unique($sortOrders)) !== $totalItems) {
            throw new InvalidArgumentException('Navbar item sort orders must be unique.');
        }

        return $prepared;
    }

    /**
     * Publish the given portfolio.
     *
     * @param Portfolio $portfolio
     * @return Portfolio
     * @throws InvalidArgumentException|Throwable
     */
    public function publish(Portfolio $portfolio): Portfolio
    {
        if ($portfolio->status === 'published') {
            throw new InvalidArgumentException("Portfolio '{$portfolio->name}' is already published.");
        }

        return DB::transaction(function () use ($portfolio) {
            $portfolio->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            return $portfolio;
        });
    }

    /**
     * Unpublish the given portfolio and move it back to draft.
     *
     * @param Portfolio $portfolio
     * @return Portfolio
     * @throws InvalidArgumentException|Throwable
     */
    public function unpublish(Portfolio $portfolio): Portfolio
    {
        if ($portfolio->status === 'draft') {
            throw new InvalidArgumentException("Portfolio '{$portfolio->name}' is already a draft.");
        }

        $updated = DB::transaction(function () use ($portfolio) {
            $portfolio->update([
                'status' => 'draft',
                'published_at' => null,
            ]);

            return $portfolio;
        });

        $this->previewService()->revokeAllForPortfolio($updated);

        return $updated;
    }

    private function previewService(): PortfolioPreviewService
    {
        return $this->previewService ?? app(PortfolioPreviewService::class);
    }

    private function photoService(): CloudinaryProfilePhotoService
    {
        return $this->photoService ?? app(CloudinaryProfilePhotoService::class);
    }

    private function cleanupCloudinaryAssetQuietly(Portfolio $portfolio, string $publicId): void
    {
        try {
            $this->photoService()->delete($portfolio, $publicId);
        } catch (Throwable $exception) {
            Log::warning('Best-effort Cloudinary profile photo cleanup failed.', [
                'portfolio_id' => $portfolio->id,
                'public_id' => $publicId,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Toggle publication status between published and draft.
     *
     * @param Portfolio $portfolio
     * @return Portfolio
     * @throws InvalidArgumentException|Throwable
     */
    public function togglePublish(Portfolio $portfolio): Portfolio
    {
        return $portfolio->status === 'published'
            ? $this->unpublish($portfolio)
            : $this->publish($portfolio);
    }

    /**
     * Prepare skills list for mass creation, normalizing and deduplicating names.
     */
    protected function prepareSkills(array $skillsData): array
    {
        $prepared = [];
        $seen = [];
        foreach ($skillsData as $skill) {
            $name = is_array($skill) ? trim((string) ($skill['name'] ?? '')) : trim((string) $skill);
            $lower = strtolower($name);
            if ($name !== '' && !in_array($lower, $seen, true)) {
                $seen[] = $lower;
                $prepared[] = ['name' => $name];
            }
        }
        return $prepared;
    }
}
