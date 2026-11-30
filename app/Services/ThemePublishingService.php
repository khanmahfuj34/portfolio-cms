<?php

namespace App\Services;

use App\Models\Theme;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Throwable;

/**
 * Backward-compatible delegator; canonical theme lifecycle logic lives in ThemeService.
 */
class ThemePublishingService
{
    public function __construct(
        private readonly ThemeService $themeService
    ) {}

    /**
     * @throws AuthorizationException|InvalidArgumentException|Throwable
     */
    public function publish(Theme $theme, User $actor): Theme
    {
        return $this->themeService->publish($theme, $actor);
    }

    /**
     * @throws AuthorizationException|InvalidArgumentException|Throwable
     */
    public function unpublish(Theme $theme, User $actor): Theme
    {
        return $this->themeService->unpublish($theme, $actor);
    }

    /**
     * @throws AuthorizationException|InvalidArgumentException|Throwable
     */
    public function archive(Theme $theme, User $actor): Theme
    {
        return $this->themeService->archive($theme, $actor);
    }

    /**
     * @throws AuthorizationException|InvalidArgumentException|Throwable
     */
    public function restore(Theme $theme, User $actor): Theme
    {
        return $this->themeService->restore($theme, $actor);
    }
}
