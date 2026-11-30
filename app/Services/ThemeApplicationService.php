<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Throwable;

/**
 * Backward-compatible delegator; canonical theme application logic lives in ThemeService.
 */
class ThemeApplicationService
{
    public function __construct(
        private readonly ThemeService $themeService
    ) {}

    /**
     * @throws AuthorizationException|InvalidArgumentException|Throwable
     */
    public function apply(Theme $theme, Portfolio $portfolio, User $actor): Portfolio
    {
        return $this->themeService->apply($theme, $portfolio, $actor);
    }
}
