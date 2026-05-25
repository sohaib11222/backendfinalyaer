<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('store_name');
            $table->string('store_email')->nullable();
            $table->string('store_phone', 20)->nullable();
            $table->string('store_location')->nullable();

            $table->string('referral_code')->nullable();

            $table->string('avatar_path')->nullable();
            $table->string('banner_path')->nullable();

            $table->json('categories')->nullable();
            $table->json('social_links')->nullable();

            $table->timestamps();

            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_profiles');
    }
};
