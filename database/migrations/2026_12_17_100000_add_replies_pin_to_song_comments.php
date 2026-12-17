<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('song_comments', function (Blueprint $t) {
            $t->unsignedBigInteger('parent_id')->nullable()->after('user_id');
            $t->timestamp('pinned_at')->nullable();
            $t->boolean('is_staff')->default(false);
            $t->index(['song_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::table('song_comments', function (Blueprint $t) {
            $t->dropIndex(['song_id', 'parent_id']);
            $t->dropColumn(['parent_id', 'pinned_at', 'is_staff']);
        });
    }
};
