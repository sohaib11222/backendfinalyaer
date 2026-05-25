<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('service_availability_slot_id')->nullable()->constrained('service_availability_slots')->nullOnDelete();

            $table->foreignId('buyer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_user_id')->constrained('users')->cascadeOnDelete();

            $table->dateTime('scheduled_start');
            $table->dateTime('scheduled_end');

            $table->string('status')->default('pending');

            $table->string('booking_name')->nullable();
            $table->string('booking_phone')->nullable();
            $table->text('booking_address')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['provider_user_id', 'status']);
            $table->index(['buyer_user_id', 'status']);
            $table->index(['service_id', 'scheduled_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
