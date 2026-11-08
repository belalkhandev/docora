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
            $table->json('faqs')->nullable()->after('experience');
        });

        Schema::table('doctor_translations', function (Blueprint $table): void {
            $table->json('faqs')->nullable()->after('services');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_translations', function (Blueprint $table): void {
            $table->dropColumn('faqs');
        });

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('faqs');
        });
    }
};
