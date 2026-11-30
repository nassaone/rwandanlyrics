<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('song_comments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('song_id');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('name', 60);
            $t->text('body');
            $t->string('status', 16)->default('visible'); // visible, pending, hidden
            $t->unsignedInteger('reports')->default(0);
            $t->string('fingerprint', 64);
            $t->timestamps();
            $t->index(['song_id', 'status', 'id']);
        });

        Schema::create('comment_reports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('comment_id');
            $t->string('fingerprint', 64);
            $t->timestamps();
            $t->unique(['comment_id', 'fingerprint']);
        });

        Schema::create('song_meanings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('song_id');
            $t->unsignedBigInteger('user_id');
            $t->text('body');
            $t->string('status', 16)->default('pending'); // pending, approved
            $t->boolean('by_artist')->default(false);
            $t->timestamps();
            $t->unique(['song_id', 'user_id']);
            $t->index(['song_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('song_meanings');
        Schema::dropIfExists('comment_reports');
        Schema::dropIfExists('song_comments');
    }
};
