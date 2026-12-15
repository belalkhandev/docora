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
            $table->string('type', 20)->default('medical')->after('registration_number')->index();
            $table->string('bmdc_certificate_path')->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'bmdc_certificate_path']);
        });
    }
};
