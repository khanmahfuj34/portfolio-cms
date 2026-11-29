<?php

namespace Tests\Feature;

use App\Mail\PortfolioContactMail;
use App\Models\Portfolio;
use App\Models\PortfolioDomain;
use App\Models\PortfolioProfile;
use App\Models\User;
use App\Services\PortfolioPreviewService;
use App\Services\PortfolioService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class PortfolioContactTest extends TestCase
{
    use DatabaseTransactions;

    private PortfolioService $portfolioService;
    private PortfolioPreviewService $previewService;

    private User $activeOwner;
    private User $otherOwner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->portfolioService = app(PortfolioService::class);
        $this->previewService = app(PortfolioPreviewService::class);

        $this->activeOwner = User::factory()->create([
            'name' => 'Active Portfolio Owner',
            'email' => 'owner-active-' . uniqid() . '@example.test',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->otherOwner = User::factory()->create([
            'name' => 'Other Owner',
            'email' => 'owner-other-' . uniqid() . '@example.test',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function createPortfolio(
        ?User $owner = null,
        ?string $profileEmail = null,
        bool $published = true,
        ?string $customDomain = null
    ): Portfolio {
        $owner ??= $this->activeOwner;
        $suffix = uniqid();
        $slug = 'contact-site-' . $suffix;

        $portfolio = $this->portfolioService->create(
            $owner,
            [
                'name' => 'Showcase ' . $suffix,
                'slug' => $slug,
                'description' => 'Portfolio contact audit target.',
            ],
            [
                'full_name' => 'Creator ' . $suffix,
                'professional_title' => 'Software Architect',
                'email' => $profileEmail,
                'location' => 'Dhaka',
                'bio' => 'Building resilient web apps.',
            ],
            [
                ['label' => 'Home', 'section_key' => 'home', 'sort_order' => 1, 'is_visible' => true],
                ['label' => 'Contact', 'section_key' => 'contact', 'sort_order' => 2, 'is_visible' => true],
            ]
        );

        if ($customDomain !== null) {
            PortfolioDomain::create([
                'portfolio_id' => $portfolio->id,
                'domain' => $customDomain,
                'type' => PortfolioDomain::TYPE_CUSTOM,
                'is_primary' => false,
                'is_verified' => true,
                'verified_at' => now(),
            ]);
        }

        if ($published) {
            return $this->portfolioService->publish($portfolio);
        }

        return $portfolio->fresh();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jordan Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Project Collaboration',
            'message' => 'Hello, I would like to discuss a software project with you.',
            'website' => '',
        ], $overrides);
    }

    public function test_valid_submission_on_subdomain_custom_domain_and_legacy_slug_sends_mail_with_safe_headers(): void
    {
        Mail::fake();

        $profileEmail = 'public-contact-' . uniqid() . '@example.test';
        $customHost = 'portfolio-' . uniqid() . '.example.test';
        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: $profileEmail,
            published: true,
            customDomain: $customHost
        );

        // 1. Subdomain POST /contact
        $subdomainRes = $this->post("http://{$portfolio->slug}.localhost/contact", $this->validPayload([
            'name' => '<script>alert(1)</script> Alex',
        ]));
        $subdomainRes->assertRedirect('/#contact')
            ->assertSessionHas('contact_success', 'Your message has been sent successfully.');

        // 2. Verified custom domain POST /contact
        $customRes = $this->post("http://{$customHost}/contact", $this->validPayload([
            'subject' => 'Custom Domain Inquiry',
        ]));
        $customRes->assertRedirect('/#contact')
            ->assertSessionHas('contact_success');

        // 3. Legacy base-domain slug POST /{slug}/contact
        $slugRes = $this->post("http://localhost/{$portfolio->slug}/contact", $this->validPayload([
            'subject' => 'Slug Route Inquiry',
        ]));
        $slugRes->assertRedirect("/{$portfolio->slug}#contact")
            ->assertSessionHas('contact_success');

        Mail::assertSentCount(3);
        Mail::assertSent(PortfolioContactMail::class, function (PortfolioContactMail $mail) use ($profileEmail, $portfolio) {
            if (! $mail->hasTo($profileEmail)) {
                return false;
            }

            $envelope = $mail->envelope();
            $fromAddress = $envelope->from?->address;
            $replyToAddresses = array_map(fn ($addr) => $addr->address, $envelope->replyTo);

            // From must stay configured application sender; visitor email is Reply-To only
            $this->assertSame((string) config('mail.from.address'), $fromAddress);
            $this->assertContains('visitor@example.test', $replyToAddresses);
            $this->assertStringContainsString($portfolio->name, (string) $envelope->subject);

            // Rendered HTML safely escapes XSS input
            $rendered = $mail->render();
            $this->assertStringNotContainsString('<script>alert(1)</script>', $rendered);
            if ($mail->contactSubject === 'Project Collaboration') {
                $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $rendered);
            }

            return true;
        });
    }

    public function test_recipient_falls_back_to_active_owner_email_when_profile_email_is_missing(): void
    {
        Mail::fake();

        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: null,
            published: true
        );

        $this->post("http://{$portfolio->slug}.localhost/contact", $this->validPayload())
            ->assertRedirect('/#contact')
            ->assertSessionHas('contact_success');

        Mail::assertSent(PortfolioContactMail::class, function (PortfolioContactMail $mail) {
            return $mail->hasTo($this->activeOwner->email);
        });
    }

    public function test_missing_recipient_or_inactive_owner_without_profile_email_fails_gracefully_without_leaking_email(): void
    {
        Mail::fake();

        $inactiveOwner = User::factory()->create([
            'email' => 'secret-inactive-' . uniqid() . '@example.test',
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
        ]);

        $portfolio = $this->createPortfolio(
            owner: $inactiveOwner,
            profileEmail: null,
            published: true
        );

        $response = $this->post("http://{$portfolio->slug}.localhost/contact", $this->validPayload());
        $response->assertRedirect('/#contact')
            ->assertSessionHas('contact_error', 'This portfolio is not currently able to receive messages.');

        $jsonResponse = $this->postJson("http://{$portfolio->slug}.localhost/contact", $this->validPayload());
        $jsonResponse->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonMissing(['email' => $inactiveOwner->email]);

        $this->assertStringNotContainsString($inactiveOwner->email, $jsonResponse->getContent());
        Mail::assertNothingSent();
    }

    public function test_unpublished_or_future_portfolio_and_reserved_paths_are_rejected(): void
    {
        Mail::fake();

        $draftPortfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'draft@example.test',
            published: false
        );

        $futurePortfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'future@example.test',
            published: true
        );
        $futurePortfolio->forceFill(['published_at' => now()->addDay()])->save();

        $this->post("http://{$draftPortfolio->slug}.localhost/contact", $this->validPayload())->assertNotFound();
        $this->post("http://localhost/{$draftPortfolio->slug}/contact", $this->validPayload())->assertNotFound();
        $this->post("http://{$futurePortfolio->slug}.localhost/contact", $this->validPayload())->assertNotFound();

        // Base-host /contact and reserved slugs return 404
        $this->post('http://localhost/contact', $this->validPayload())->assertNotFound();
        $this->post('http://localhost/admin/contact', $this->validPayload())->assertNotFound();

        Mail::assertNothingSent();
    }

    public function test_preview_mode_submissions_are_rejected(): void
    {
        Mail::fake();

        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'preview@example.test',
            published: true
        );
        $token = $this->previewService->generateToken($portfolio, $this->activeOwner);

        // Preview query token
        $this->post("http://{$portfolio->slug}.localhost/contact?preview_token={$token}", $this->validPayload())
            ->assertForbidden();

        // Preview JSON request
        $this->postJson("http://{$portfolio->slug}.localhost/contact?preview=1", $this->validPayload())
            ->assertForbidden()
            ->assertJsonPath('success', false);

        // Preview Referer header
        $this->withHeader('Referer', "http://{$portfolio->slug}.localhost/?preview_token={$token}")
            ->post("http://{$portfolio->slug}.localhost/contact", $this->validPayload())
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_invalid_inputs_header_injection_and_honeypot_are_rejected(): void
    {
        Mail::fake();

        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'validate@example.test',
            published: true
        );

        // Invalid email and missing fields
        $this->postJson("http://{$portfolio->slug}.localhost/contact", [
            'name' => '',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        // Header injection CR/LF payload rejected
        $this->postJson("http://{$portfolio->slug}.localhost/contact", $this->validPayload([
            'subject' => "Hello\r\nBcc: attacker@evil.test",
            'name' => "Alex\nCc: evil@evil.test",
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'subject']);

        // Filled honeypot field rejected
        $this->postJson("http://{$portfolio->slug}.localhost/contact", $this->validPayload([
            'website' => 'https://spam-bot.example.test',
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['website']);

        Mail::assertNothingSent();
    }

    public function test_rate_limit_is_enforced_per_ip_and_portfolio(): void
    {
        Mail::fake();

        $portfolioA = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'rate-a@example.test',
            published: true
        );
        $portfolioB = $this->createPortfolio(
            owner: $this->otherOwner,
            profileEmail: 'rate-b@example.test',
            published: true
        );

        RateLimiter::clear('127.0.0.1|portfolio:' . $portfolioA->id);
        RateLimiter::clear('127.0.0.1|portfolio:' . $portfolioB->id);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson("http://{$portfolioA->slug}.localhost/contact", $this->validPayload())
                ->assertOk();
        }

        // 6th attempt within 1 minute on Portfolio A is throttled
        $this->postJson("http://{$portfolioA->slug}.localhost/contact", $this->validPayload())
            ->assertStatus(429);

        // Portfolio B for same IP maintains its own independent limit
        $this->postJson("http://{$portfolioB->slug}.localhost/contact", $this->validPayload())
            ->assertOk();
    }

    public function test_visitor_cannot_manipulate_recipient_or_target_portfolio_via_payload(): void
    {
        Mail::fake();

        $expectedRecipient = 'legit-owner-' . uniqid() . '@example.test';
        $portfolioA = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: $expectedRecipient,
            published: true
        );
        $portfolioB = $this->createPortfolio(
            owner: $this->otherOwner,
            profileEmail: 'other-target-' . uniqid() . '@example.test',
            published: true
        );

        $this->postJson("http://{$portfolioA->slug}.localhost/contact", $this->validPayload([
            'to' => 'attacker@evil.test',
            'recipient' => 'attacker@evil.test',
            'recipient_email' => 'attacker@evil.test',
            'portfolio_id' => $portfolioB->id,
            'user_id' => $this->otherOwner->id,
        ]))->assertOk();

        Mail::assertSent(PortfolioContactMail::class, function (PortfolioContactMail $mail) use ($expectedRecipient) {
            return $mail->hasTo($expectedRecipient)
                && ! $mail->hasTo('attacker@evil.test');
        });
    }

    public function test_json_response_and_mail_transport_failure_handling_hide_internal_errors(): void
    {
        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'transport-check-' . uniqid() . '@example.test',
            published: true
        );

        // Successful JSON response hides owner email
        Mail::fake();
        $okRes = $this->postJson("http://{$portfolio->slug}.localhost/contact", $this->validPayload());
        $okRes->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Your message has been sent successfully.',
            ]);
        $this->assertStringNotContainsString($portfolio->profile->email, $okRes->getContent());
        $this->assertStringNotContainsString($this->activeOwner->email, $okRes->getContent());

        // Simulated Resend / Mail transport exception is sanitized
        Mail::shouldReceive('to')
            ->once()
            ->with($portfolio->profile->email)
            ->andThrow(new RuntimeException('Resend secret error re_12345_internal_trace'));

        $failJson = $this->postJson("http://{$portfolio->slug}.localhost/contact", $this->validPayload());
        $failJson->assertStatus(503)
            ->assertJson([
                'success' => false,
                'message' => 'Unable to send your message right now. Please try again later.',
            ]);
        $this->assertStringNotContainsString('re_12345', $failJson->getContent());
        $this->assertStringNotContainsString('Resend secret error', $failJson->getContent());

        // Web redirect failure also shows generic flash error without internal details
        Mail::shouldReceive('to')
            ->once()
            ->with($portfolio->profile->email)
            ->andThrow(new RuntimeException('Resend secret error re_12345_internal_trace'));

        $this->post("http://{$portfolio->slug}.localhost/contact", $this->validPayload())
            ->assertRedirect('/#contact')
            ->assertSessionHas('contact_error', 'Unable to send your message right now. Please try again later.');
    }

    public function test_default_theme_renders_contact_form_with_context_specific_action_and_disables_preview(): void
    {
        $customHost = 'default-render-' . uniqid() . '.example.test';
        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: null,
            published: true,
            customDomain: $customHost
        );

        // 1. Subdomain renders action="/contact" with all visible form inputs and preserves privacy
        $subRes = $this->get("http://{$portfolio->slug}.localhost/");
        $subRes->assertOk()
            ->assertSee('data-contact-form-container', false)
            ->assertSee('action="/contact"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="website"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="subject"', false)
            ->assertSee('name="message"', false)
            ->assertSee('Send Message')
            ->assertDontSee($this->activeOwner->email)
            ->assertDontSee('Get in touch at');

        // 2. Verified custom domain renders action="/contact"
        $customRes = $this->get("http://{$customHost}/");
        $customRes->assertOk()
            ->assertSee('action="/contact"', false);

        // 3. Legacy base-domain slug renders action="/{slug}/contact"
        $slugRes = $this->get("http://localhost/{$portfolio->slug}");
        $slugRes->assertOk()
            ->assertSee("action=\"/{$portfolio->slug}/contact\"", false);

        // 4. Draft preview disables contact form submission
        $draft = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'draft-hidden@example.test',
            published: false
        );
        $token = $this->previewService->generateToken($draft, $this->activeOwner);

        $previewRes = $this->get("http://{$draft->slug}.localhost/?preview_token={$token}");
        $previewRes->assertOk()
            ->assertSee('Preview mode is active. Sending messages is disabled until viewed on the live portfolio.')
            ->assertSee('disabled', false);
    }

    public function test_default_theme_renders_contact_form_even_without_contact_nav_item(): void
    {
        $portfolio = $this->createPortfolio(
            owner: $this->activeOwner,
            profileEmail: 'owner-contact@example.test',
            published: true
        );

        // Typical DB state: nav items only contain home, about, projects, skills (no contact item)
        $portfolio->navItems()->delete();
        $portfolio->navItems()->createMany([
            ['label' => 'Home', 'href' => '#home', 'section_key' => 'home', 'order_index' => 0, 'is_visible' => true],
            ['label' => 'About', 'href' => '#about', 'section_key' => 'about', 'order_index' => 1, 'is_visible' => true],
            ['label' => 'Projects', 'href' => '#projects', 'section_key' => 'projects', 'order_index' => 2, 'is_visible' => true],
            ['label' => 'Skills', 'href' => '#skills', 'section_key' => 'skills', 'order_index' => 3, 'is_visible' => true],
        ]);

        $response = $this->get("http://{$portfolio->slug}.localhost/");

        $response->assertOk()
            ->assertSee('id="contact"', false)
            ->assertSee('Get In Touch')
            ->assertSee('data-contact-form-container', false)
            ->assertSee('action="/contact"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="subject"', false)
            ->assertSee('name="message"', false)
            ->assertSee('Send Message');
    }
}
