<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_category_id')->constrained('service_categories');

            $table->string('name');
            $table->string('slug');
            $table->text('short_description')->nullable();
            $table->longText('full_description')->nullable();

            $table->decimal('price_from', 12, 2);
            $table->decimal('price_to', 12, 2)->nullable();
            $table->decimal('discount_price', 12, 2)->nullable();

            $table->string('video_path')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['service_category_id', 'is_active']);
            $table->unique(['provider_user_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
