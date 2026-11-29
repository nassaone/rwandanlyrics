<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A visitor asking for lyrics: either for a song on the site (song_id) or one we do not have yet (title). */
class LyricRequest extends Model
{
    protected $guarded = ['*'];

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }
}
