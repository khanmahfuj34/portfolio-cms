<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use App\Services\PortfolioPreviewService;
use App\Services\PortfolioService;
use App\Services\PortfolioThemeResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DefaultThemeTest extends TestCase
{
    use DatabaseTransactions;

    private PortfolioService $portfolioService;
    private PortfolioPreviewService $previewService;
    private PortfolioThemeResolver $resolver;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->portfolioService = app(PortfolioService::class);
        $this->previewService = app(PortfolioPreviewService::class);
        $this->resolver = app(PortfolioThemeResolver::class);

        $this->owner = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_default_theme_is_organized_under_portfolio_themes_default_folder(): void
    {
        $this->assertSame('portfolio-themes.default.index', PortfolioThemeResolver::DEFAULT_VIEW);
        $this->assertTrue(view()->exists('portfolio-themes.default.index'));
        $this->assertFileExists(resource_path('css/portfolio-themes/default.css'));
        $this->assertFileExists(resource_path('js/portfolio-themes/default.js'));
        $this->assertFileExists(resource_path('views/portfolio/partials/contact-form.blade.php'));

        $portfolio = new Portfolio(['name' => 'Sample']);
        $this->assertSame('portfolio-themes.default.index', $this->resolver->resolveView($portfolio));
    }

    public function test_default_theme_renders_dynamic_cms_data_without_hardcoded_placeholder_text(): void
    {
        $slug = 'def-full-' . uniqid();
        $portfolio = $this->portfolioService->create(
            $this->owner,
            [
                'name' => 'Backend Platform',
                'slug' => $slug,
                'description' => 'Distributed systems and API platform engineering.',
            ],
            [
                'full_name' => 'Zayd Rahman',
                'professional_title' => 'Staff Backend Engineer',
                'email' => 'zayd@example.test',
                'location' => 'Sylhet, BD',
                'bio' => 'Designing resilient multi-tenant backends in PHP and Go.',
            ],
            [
                ['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true],
                ['label' => 'About', 'section_key' => 'about', 'sort_order' => 2, 'is_visible' => true],
                ['label' => 'Projects', 'section_key' => 'projects', 'sort_order' => 3, 'is_visible' => true],
                ['label' => 'Skills', 'section_key' => 'skills', 'sort_order' => 4, 'is_visible' => true],
                ['label' => 'GitHub', 'url' => 'https://github.com/zayd', 'sort_order' => 5, 'is_visible' => true],
                ['label' => 'Contact', 'section_key' => 'contact', 'sort_order' => 6, 'is_visible' => true],
            ],
            [['name' => 'Laravel'], ['name' => 'PostgreSQL'], ['name' => 'Redis']],
            [[
                'title' => 'Relay Engine',
                'description' => 'Event router handling high throughput webhooks.',
                'thumbnail' => 'https://example.com/relay.png',
                'live_url' => 'https://relay.example.test',
                'github_url' => 'https://github.com/zayd/relay',
                'technologies' => ['PHP', 'Redis'],
                'is_featured' => true,
                'is_visible' => true,
                'sort_order' => 1,
            ]]
        );
        $published = $this->portfolioService->publish($portfolio);

        $response = $this->get("http://{$published->primaryDomain->domain}/");

        $response->assertOk()
            ->assertViewIs('portfolio-themes.default.index')
            ->assertSee('Zayd Rahman')
            ->assertSee('Staff Backend Engineer')
            ->assertSee('Sylhet, BD')
            ->assertSee('Designing resilient multi-tenant backends in PHP and Go.')
            ->assertSee('Relay Engine')
            ->assertSee('https://relay.example.test', false)
            ->assertSee('https://github.com/zayd/relay', false)
            ->assertSee('Laravel')
            ->assertSee('PostgreSQL')
            ->assertSee('data-contact-form-container', false)
            ->assertSee('action="/contact"', false)
            ->assertSee('data-dt-progress', false)
            ->assertSee('data-dt-mobile-toggle', false)
            ->assertSee('href="#contact"', false)
            ->assertSee('href="#projects"', false)
            ->assertDontSee('Available for opportunities')
            ->assertDontSee('Download CV');
    }

    public function test_default_theme_hides_missing_optional_sections_and_supports_draft_preview(): void
    {
        $slug = 'def-minimal-' . uniqid();
        $draft = $this->portfolioService->create(
            $this->owner,
            ['name' => 'Minimal Portfolio', 'slug' => $slug],
            ['full_name' => 'Lina Das'],
            [['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true]]
        );

        $signedUrl = $this->previewService->generatePreviewUrl($draft, $this->owner);

        $response = $this->get($signedUrl);

        $response->assertOk()
            ->assertViewIs('portfolio-themes.default.index')
            ->assertSee('Lina Das')
            ->assertSee('Admin Preview Mode')
            ->assertSee('Preview mode is active. Sending messages is disabled until viewed on the live portfolio.')
            ->assertDontSee('id="about"', false)
            ->assertDontSee('id="projects"', false)
            ->assertDontSee('id="skills"', false)
            ->assertDontSee('data-portfolio-avatar', false)
            ->assertDontSee('Available for opportunities')
            ->assertDontSee('View Projects');
    }
}
