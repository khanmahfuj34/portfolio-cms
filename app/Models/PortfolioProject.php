<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioProject extends Model
{
    protected $fillable = [
        'portfolio_id',
        'title',
        'description',
        'thumbnail',
        'live_url',
        'github_url',
        'technologies',
        'is_featured',
        'is_visible',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'technologies' => 'array',
            'is_featured' => 'boolean',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }


    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    /**
     * Normalize, trim, and deduplicate a list of technology labels.
     *
     * @param  array<int, mixed>  $technologies
     * @return array<int, string>
     */
    public static function normalizeTechnologies(array $technologies): array
    {
        $normalized = array_map(
            static fn ($technology): string => trim((string) $technology),
            $technologies
        );

        $normalized = array_filter(
            $normalized,
            static fn (string $technology): bool => $technology !== ''
        );

        return array_values(array_unique($normalized));
    }
}
