<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->timestamp('imported_at')->nullable()->after('published_at');
            $table->timestamp('claimed_at')->nullable()->after('imported_at');
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn(['imported_at', 'claimed_at']);
        });
    }
};
