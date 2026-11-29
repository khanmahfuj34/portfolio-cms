<?php

namespace App\Providers;

use App\Models\Portfolio;
use App\Models\Theme;
use App\Policies\PortfolioPolicy;
use App\Policies\ThemePolicy;
use App\Services\PortfolioDomainService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Portfolio::class, PortfolioPolicy::class);
        Gate::policy(Theme::class, ThemePolicy::class);

        RateLimiter::for('portfolio-contact', function (Request $request) {
            $slug = $request->route('slug');
            $portfolioId = null;

            if (is_string($slug) && $slug !== '') {
                $portfolioId = Portfolio::query()
                    ->where('slug', strtolower($slug))
                    ->value('id');
            } else {
                $domain = app(PortfolioDomainService::class)->resolveVerifiedDomain($request->getHost());
                $portfolioId = $domain?->portfolio_id;
            }

            $bucket = $portfolioId
                ? 'portfolio:' . $portfolioId
                : 'target:' . strtolower((string) ($slug ?: $request->getHost()));

            return Limit::perMinute(5)->by($request->ip() . '|' . $bucket);
        });
    }
}
