<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A request to own an artist profile on Vocal Vibes Nation Pro. All fields are set in code. */
class ArtistClaim extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
