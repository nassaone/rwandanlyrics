<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lyric_requests', function (Blueprint $t) {
            $t->string('email', 190)->nullable();
            $t->timestamp('fulfilled_at')->nullable();
            $t->timestamp('notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lyric_requests', function (Blueprint $t) {
            $t->dropColumn(['email', 'fulfilled_at', 'notified_at']);
        });
    }
};
