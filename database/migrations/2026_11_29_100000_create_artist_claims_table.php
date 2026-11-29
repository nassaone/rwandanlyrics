<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_claims', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('artist_id')->nullable()->index();
            $t->string('artist_name');
            $t->string('role', 20)->default('artist');
            $t->string('proof_url');
            $t->string('phone', 30)->nullable();
            $t->text('message')->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
        });

        Schema::table('artists', function (Blueprint $t) {
            $t->unsignedBigInteger('claimed_by')->nullable()->index();
            $t->timestamp('claimed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('artists', function (Blueprint $t) {
            $t->dropIndex(['claimed_by']);
            $t->dropColumn(['claimed_by', 'claimed_at']);
        });
        Schema::dropIfExists('artist_claims');
    }
};
