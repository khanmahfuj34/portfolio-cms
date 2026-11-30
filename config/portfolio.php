<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Base Domain for Public Portfolio Subdomains
    |--------------------------------------------------------------------------
    |
    | Locally this defaults to "localhost" (so portfolios resolve under
    | http://{slug}.localhost:8000). In production, set PORTFOLIO_BASE_DOMAIN
    | to your primary root domain (e.g., "portfoliocms.com").
    |
    */
    'base_domain' => strtolower((string) env('PORTFOLIO_BASE_DOMAIN', 'localhost')),

    /*
    |--------------------------------------------------------------------------
    | Local Root-Level Portfolio TLD (Optional, Local/Testing Only)
    |--------------------------------------------------------------------------
    |
    | When set in local/testing environments (e.g. "test"), portfolios resolve
    | as independent root-level hostnames ({slug}.test) instead of nested
    | subdomains under base_domain, while base_domain serves the CMS itself.
    |
    */
    'local_portfolio_tld' => strtolower(trim((string) env('PORTFOLIO_LOCAL_TLD', ''), ". \t\n\r\0\x0B")),

    /*
    |--------------------------------------------------------------------------
    | Reserved Subdomain Labels
    |--------------------------------------------------------------------------
    |
    | Platform-reserved labels that cannot be registered as portfolio subdomains.
    |
    */
    'reserved_subdomains' => [
        'admin',
        'api',
        'www',
        'login',
        'logout',
        'register',
        'dashboard',
        'portfolio-cms',
        'profiles',
        'portfolios',
        'storage',
        'build',
        'assets',
        'mail',
        'app',
        'static',
        'cdn',
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Slug Route Fallback
    |--------------------------------------------------------------------------
    |
    | Keeps /{slug} on the base domain temporarily active for backward
    | compatibility and existing slug-based tests while transitioning to
    | subdomain URLs. Can be disabled via PORTFOLIO_LEGACY_SLUG_FALLBACK=false.
    |
    */
    'legacy_slug_fallback' => (bool) env('PORTFOLIO_LEGACY_SLUG_FALLBACK', true),
];
