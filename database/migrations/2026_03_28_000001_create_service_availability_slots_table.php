<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_availability_slots')) {
            Schema::table('service_availability_slots', function (Blueprint $table) {
                try {
                    $table->index(['service_id', 'day_of_week', 'is_active'], 'svc_avail_svc_dow_act_idx');
                } catch (\Throwable $e) {
                    // ignore if index already exists or cannot be created
                }
            });

            return;
        }

        Schema::create('service_availability_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['service_id', 'day_of_week', 'is_active'], 'svc_avail_svc_dow_act_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_availability_slots');
    }
};
