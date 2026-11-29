<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioProfile extends Model
{
    protected $fillable = [
        'portfolio_id',
        'full_name',
        'professional_title',
        'email',
        'location',
        'bio',
        'profile_photo_path',
        'profile_photo_public_id',
    ];

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    /**
     * Resolve the public URL for this profile's photo (Cloudinary secure URL,
     * root-relative asset path, or legacy storage-relative path).
     */
    public function photoUrl(): ?string
    {
        $raw = is_string($this->profile_photo_path) ? trim($this->profile_photo_path) : '';
        if ($raw === '' || str_contains($raw, '..') || preg_match('/[\r\n\x00]/', $raw)) {
            return null;
        }

        if (preg_match('/^(?:https?:\/\/|\/(?!\/))/i', $raw)) {
            return $raw;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $raw) || str_starts_with($raw, '//')) {
            return null;
        }

        return asset('storage/' . ltrim($raw, '/'));
    }
}