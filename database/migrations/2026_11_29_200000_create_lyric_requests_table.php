<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lyric_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('song_id')->nullable()->index();
            $t->string('title', 200)->nullable();
            $t->string('artist_name', 200)->nullable();
            $t->string('link', 255)->nullable();
            $t->string('fingerprint', 64);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->unique(['song_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lyric_requests');
    }
};
