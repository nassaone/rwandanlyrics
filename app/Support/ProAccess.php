<?php

namespace App\Support;

use App\Models\Artist;

class ProAccess
{
    /** True when the signed-in user owns at least one artist profile. Checked once per request. */
    public static function ownsArtist(): bool
    {
        if (! auth()->check()) {
            return false;
        }

        $bag = request()->attributes;
        if (! $bag->has('owns_artist')) {
            $bag->set('owns_artist', Artist::where('claimed_by', auth()->id())->exists());
        }

        return (bool) $bag->get('owns_artist');
    }
}
