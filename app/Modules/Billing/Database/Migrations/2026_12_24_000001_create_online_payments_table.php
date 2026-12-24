<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 32)->unique();
            $table->string('gateway_reference', 60)->nullable();
            $table->string('status', 12)->default('open');
            $table->string('gateway_status', 30)->nullable();
            $table->json('items');
            $table->decimal('amount', 10, 2);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payments');
    }
};
