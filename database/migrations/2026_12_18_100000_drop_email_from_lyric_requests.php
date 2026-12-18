<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['email', 'notified_at'] as $column) {
            if (Schema::hasColumn('lyric_requests', $column)) {
                Schema::table('lyric_requests', fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }

    public function down(): void
    {
        Schema::table('lyric_requests', function (Blueprint $t) {
            $t->string('email', 190)->nullable();
            $t->timestamp('notified_at')->nullable();
        });
    }
};
