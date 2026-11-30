<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SongMeaning extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['by_artist' => 'boolean'];

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }
}
