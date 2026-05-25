<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->string('verification_status')->default('approved')->after('banner_path');
            $table->timestamp('verification_requested_at')->nullable()->after('verification_status');
            $table->timestamp('verification_reviewed_at')->nullable()->after('verification_requested_at');
            $table->text('verification_review_notes')->nullable()->after('verification_reviewed_at');

            $table->index(['verification_status', 'verification_requested_at'], 'pp_ver_status_req_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->dropIndex('pp_ver_status_req_at_idx');
            $table->dropColumn([
                'verification_status',
                'verification_requested_at',
                'verification_reviewed_at',
                'verification_review_notes',
            ]);
        });
    }
};
