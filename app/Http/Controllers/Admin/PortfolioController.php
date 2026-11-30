<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePortfolioRequest;
use App\Models\Portfolio;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService
    ) {}

    /**
     * Display a listing of client portfolio profiles.
     */
    public function index(Request $request): View
    {
        $data = $this->portfolioService->getListingData(
            search: (string) $request->query('search', ''),
            status: $request->query('status')
        );

        return view('admin.portfolios.index', $data);
    }

    /**
     * Show the form for creating a new portfolio.
     */
    public function create(): View
    {
        return view('admin.portfolios.create');
    }

    /**
     * Show the form for editing an existing portfolio.
     */
    public function edit(Portfolio $portfolio): View
    {
        Gate::authorize('update', $portfolio);

        $portfolio->load(['profile', 'navItems', 'skills', 'projects', 'primaryDomain']);

        return view('admin.portfolios.edit', compact('portfolio'));
    }

    /**
     * Store a newly created portfolio in storage.
     */
    public function store(
        StorePortfolioRequest $request
    ): RedirectResponse {
        $payloads = $request->toPortfolioPayloads();

        try {
            $this->portfolioService->create(
                $request->user(),
                $payloads['portfolio'],
                $payloads['profile'],
                $payloads['nav_items'],
                $payloads['skills'],
                $payloads['projects'],
                $request->file('profile_photo')
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['profile_photo' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.profiles.index')
            ->with('success', 'Portfolio created successfully.');
    }

    /**
     * Publish a portfolio.
     */
    public function publish(Portfolio $portfolio): RedirectResponse
    {
        Gate::authorize('publish', $portfolio);

        try {
            $this->portfolioService->publish($portfolio);

            return back()->with(
                'success',
                "Portfolio '{$portfolio->name}' was published successfully and is now live."
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Unpublish a portfolio and return to draft.
     */
    public function unpublish(Portfolio $portfolio): RedirectResponse
    {
        Gate::authorize('unpublish', $portfolio);

        try {
            $this->portfolioService->unpublish($portfolio);

            return back()->with(
                'success',
                "Portfolio '{$portfolio->name}' was moved to Draft and is no longer public."
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Toggle the publication status of a portfolio.
     */
    public function togglePublish(Portfolio $portfolio): RedirectResponse
    {
        $ability = $portfolio->status === 'published' ? 'unpublish' : 'publish';
        Gate::authorize($ability, $portfolio);

        try {
            $updated = $this->portfolioService->togglePublish($portfolio);
            $statusLabel = ucfirst($updated->status);

            return back()->with(
                'success',
                "Portfolio '{$portfolio->name}' is now {$statusLabel}."
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
