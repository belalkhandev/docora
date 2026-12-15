<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->timestamp('trial_requested_at')->nullable()->after('prescriptions_until');
            $table->timestamp('trial_started_at')->nullable()->after('trial_requested_at');
            $table->unsignedSmallInteger('trial_days')->nullable()->after('trial_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn(['trial_requested_at', 'trial_started_at', 'trial_days']);
        });
    }
};
