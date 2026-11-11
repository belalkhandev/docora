<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_invoices', function (Blueprint $table): void {
            $table->string('sender_phone', 20)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('account_name', 100)->nullable();
            $table->string('account_no', 60)->nullable();
            $table->string('attachment_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('doctor_invoices', function (Blueprint $table): void {
            $table->dropColumn(['sender_phone', 'bank_name', 'account_name', 'account_no', 'attachment_path']);
        });
    }
};
