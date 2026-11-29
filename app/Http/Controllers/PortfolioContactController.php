<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendPortfolioContactRequest;
use App\Models\Portfolio;
use App\Services\PortfolioContactService;
use App\Services\PortfolioDomainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class PortfolioContactController extends Controller
{
    /**
     * Reserved slugs excluded from legacy slug contact resolution.
     *
     * @var array<int, string>
     */
    private const RESERVED_SLUGS = [
        'admin',
        'api',
        'login',
        'logout',
        'register',
        'dashboard',
        'profiles',
        'portfolios',
        'build',
        'assets',
        'storage',
    ];

    public function __construct(
        private readonly PortfolioDomainService $domainService,
        private readonly PortfolioContactService $contactService,
    ) {}

    /**
     * Handle contact message submissions on portfolio subdomains or verified custom domains.
     */
    public function sendByHost(SendPortfolioContactRequest $request): RedirectResponse|JsonResponse
    {
        if ($this->domainService->isBaseHost($request->getHost())) {
            abort(404);
        }

        $domainRecord = $this->domainService->resolveVerifiedDomain($request->getHost());
        if (! $domainRecord) {
            abort(404);
        }

        $portfolio = Portfolio::query()
            ->with([
                'profile:id,portfolio_id,email',
                'user:id,email,is_active',
            ])
            ->whereKey($domainRecord->portfolio_id)
            ->firstOrFail();

        return $this->processSubmission($request, $portfolio, '/#contact');
    }

    /**
     * Handle contact message submissions via the legacy base-domain slug route.
     */
    public function sendBySlug(SendPortfolioContactRequest $request, string $slug): RedirectResponse|JsonResponse
    {
        $normalizedSlug = strtolower($slug);

        if (
            in_array($normalizedSlug, self::RESERVED_SLUGS, true)
            || $this->domainService->isReservedSubdomain($normalizedSlug)
        ) {
            abort(404);
        }

        $portfolio = Portfolio::query()
            ->with([
                'profile:id,portfolio_id,email',
                'user:id,email,is_active',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->processSubmission($request, $portfolio, "/{$portfolio->slug}#contact");
    }

    private function processSubmission(
        SendPortfolioContactRequest $request,
        Portfolio $portfolio,
        string $redirectTarget,
    ): RedirectResponse|JsonResponse {
        if (! $this->contactService->isPublished($portfolio)) {
            abort(404);
        }

        if ($this->isPreviewRequest($request)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contact submissions are disabled in preview mode.',
                ], 403);
            }

            abort(403, 'Contact submissions are disabled in preview mode.');
        }

        $validated = $request->safe()->only(['name', 'email', 'subject', 'message']);

        try {
            $this->contactService->send($portfolio, $validated);
        } catch (InvalidArgumentException) {
            $errorMessage = 'This portfolio is not currently able to receive messages.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 422);
            }

            return redirect($redirectTarget)
                ->withInput($request->only(['name', 'email', 'subject', 'message']))
                ->with('contact_error', $errorMessage);
        } catch (RuntimeException) {
            $errorMessage = 'Unable to send your message right now. Please try again later.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 503);
            }

            return redirect($redirectTarget)
                ->withInput($request->only(['name', 'email', 'subject', 'message']))
                ->with('contact_error', $errorMessage);
        }

        $successMessage = 'Your message has been sent successfully.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
            ]);
        }

        return redirect($redirectTarget)->with('contact_success', $successMessage);
    }

    private function isPreviewRequest(Request $request): bool
    {
        if (
            $request->query('preview_token') !== null
            || $request->query('preview') !== null
            || $request->input('preview_token') !== null
            || $request->boolean('preview')
        ) {
            return true;
        }

        $referer = (string) $request->headers->get('referer', '');

        return $referer !== ''
            && (str_contains($referer, 'preview_token=') || (bool) preg_match('#/preview(?:$|[/?])#i', $referer));
    }
}
