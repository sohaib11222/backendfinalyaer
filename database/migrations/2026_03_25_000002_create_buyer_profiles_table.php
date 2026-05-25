<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('username')->nullable();
            $table->string('country')->nullable();
            $table->string('state')->nullable();
            $table->string('referral_code')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->unique('user_id');
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_profiles');
    }
};
