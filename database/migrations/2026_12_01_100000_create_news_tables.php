<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->string('slug', 220)->unique();
            $t->string('excerpt', 320)->nullable();
            $t->longText('body');
            $t->string('cover_path', 255)->nullable();
            $t->string('cover_alt', 200)->nullable();
            $t->string('category', 40)->default('New releases');
            $t->string('status', 16)->default('draft'); // draft, published
            $t->timestamp('published_at')->nullable();
            $t->string('author_name', 120)->nullable();
            $t->unsignedBigInteger('author_id')->nullable();
            $t->string('seo_title', 200)->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->boolean('noindex')->default(false);
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });

        Schema::create('news_article_artist', function (Blueprint $t) {
            $t->unsignedBigInteger('news_article_id');
            $t->unsignedBigInteger('artist_id');
            $t->primary(['news_article_id', 'artist_id']);
        });

        Schema::create('news_article_song', function (Blueprint $t) {
            $t->unsignedBigInteger('news_article_id');
            $t->unsignedBigInteger('song_id');
            $t->primary(['news_article_id', 'song_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_article_song');
        Schema::dropIfExists('news_article_artist');
        Schema::dropIfExists('news_articles');
    }
};
