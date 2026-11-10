<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->date('follow_up_date')->nullable()->index();
            $table->timestamp('follow_up_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropIndex(['follow_up_date']);
            $table->dropColumn(['follow_up_date', 'follow_up_reminded_at']);
        });
    }
};
