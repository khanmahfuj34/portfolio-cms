<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\PortfolioNavItem;
use App\Models\PortfolioProfile;
use App\Models\PortfolioProject;
use App\Models\PortfolioSkill;
use App\Models\Theme;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;

class PortfolioThemeResolver
{
    public const DEFAULT_KEY = 'default';
    public const DEFAULT_VIEW = 'portfolio-themes.default.index';
    public const RIFAH_MODERN_KEY = 'rifah-modern';
    public const RIFAH_MODERN_VIEW = 'portfolio-themes.rifah-modern.index';

    /**
     * Fixed allowlist mapping approved theme_key values to static Blade views.
     * Database values are never used to construct arbitrary view names.
     *
     * @var array<string, string>
     */
    private const THEME_REGISTRY = [
        self::DEFAULT_KEY => self::DEFAULT_VIEW,
        self::RIFAH_MODERN_KEY => self::RIFAH_MODERN_VIEW,
    ];

    /**
     * @var array<string, string>
     */
    private array $registry;

    /**
     * @param  array<string, string>|null  $registryOverride
     */
    public function __construct(?array $registryOverride = null)
    {
        $this->registry = $registryOverride ?? self::THEME_REGISTRY;
    }

    /**
     * Resolve the trusted Blade view name for a portfolio without gating on lifecycle status.
     */
    public function resolveView(Portfolio $portfolio): string
    {
        $theme = $portfolio->theme;

        if (! $theme instanceof Theme) {
            return self::DEFAULT_VIEW;
        }

        $key = strtolower(trim((string) $theme->theme_key));
        if ($key === '' || ! array_key_exists($key, $this->registry)) {
            return self::DEFAULT_VIEW;
        }

        $view = $this->registry[$key];

        return View::exists($view) ? $view : self::DEFAULT_VIEW;
    }

    /**
     * Resolve the effective trusted theme key used for rendering a portfolio.
     */
    public function resolveKey(Portfolio $portfolio): string
    {
        $theme = $portfolio->theme;

        if (! $theme instanceof Theme) {
            return self::DEFAULT_KEY;
        }

        $key = strtolower(trim((string) $theme->theme_key));
        if ($key === '' || ! array_key_exists($key, $this->registry)) {
            return self::DEFAULT_KEY;
        }

        return View::exists($this->registry[$key]) ? $key : self::DEFAULT_KEY;
    }

    /**
     * Check whether a theme key exists in the trusted static registry.
     */
    public function isRegisteredKey(string $themeKey): bool
    {
        $normalized = strtolower(trim($themeKey));

        return $normalized !== '' && array_key_exists($normalized, $this->registry);
    }

    /**
     * Render a non-cacheable, non-indexed theme preview HTTP response.
     *
     * @param  array<string, mixed>  $data
     */
    public function previewResponse(string $view, array $data): Response
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Build a non-persisted neutral sample fixture for safe theme previewing.
     */
    public function buildNeutralPreviewPortfolio(Theme $theme): Portfolio
    {
        $portfolio = new Portfolio([
            'name' => $theme->name . ' Preview',
            'slug' => 'demo',
            'description' => 'Neutral structural preview demonstrating typography scales, color contrast, and section spacing for this theme.',
            'status' => 'draft',
        ]);
        $portfolio->setRelation('theme', $theme);

        $profile = new PortfolioProfile([
            'full_name' => 'Portfolio Owner',
            'professional_title' => $theme->category ? $theme->category . ' Showcase' : 'Theme Layout Preview',
            'bio' => 'This sample layout demonstrates how headings, biography copy, skill chips, and project cards render within this theme.',
            'email' => null,
            'location' => null,
            'profile_photo_path' => null,
        ]);

        $navItems = new Collection([
            new PortfolioNavItem(['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true]),
            new PortfolioNavItem(['label' => 'About', 'section_key' => 'about', 'sort_order' => 2, 'is_visible' => true]),
            new PortfolioNavItem(['label' => 'Skills', 'section_key' => 'skills', 'sort_order' => 3, 'is_visible' => true]),
            new PortfolioNavItem(['label' => 'Projects', 'section_key' => 'projects', 'sort_order' => 4, 'is_visible' => true]),
        ]);

        $skills = new Collection([
            new PortfolioSkill(['name' => 'Layout Architecture']),
            new PortfolioSkill(['name' => 'Responsive Grid']),
            new PortfolioSkill(['name' => 'Design Systems']),
            new PortfolioSkill(['name' => 'Typography']),
        ]);

        $projects = new Collection([
            new PortfolioProject([
                'title' => 'Sample Showcase Module A',
                'description' => 'Representative featured card demonstrating tag pills, typography contrast, and spacing.',
                'technologies' => ['Responsive', 'Grid', 'Accessible'],
                'is_featured' => true,
                'is_visible' => true,
                'sort_order' => 1,
            ]),
            new PortfolioProject([
                'title' => 'Sample Showcase Module B',
                'description' => 'Standard card layout preview with neutral sample copy and technology labels.',
                'technologies' => ['Templates', 'UI Layout'],
                'is_featured' => false,
                'is_visible' => true,
                'sort_order' => 2,
            ]),
        ]);

        $portfolio->setRelation('profile', $profile);
        $portfolio->setRelation('navItems', $navItems);
        $portfolio->setRelation('skills', $skills);
        $portfolio->setRelation('projects', $projects);

        return $portfolio;
    }
}
