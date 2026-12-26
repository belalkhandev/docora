<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_bills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->uuid('request_key');
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('doctor_name', 150)->nullable();
            $table->string('patient_name', 120);
            $table->string('patient_phone', 20)->nullable();
            $table->string('patient_age', 30)->nullable();
            $table->string('patient_gender', 10)->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->decimal('total', 12, 2);
            $table->decimal('paid', 12, 2)->default(0);
            $table->decimal('refunded', 12, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'sequence']);
            $table->unique(['organization_id', 'request_key']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['organization_id', 'patient_phone']);
        });

        Schema::create('patient_bill_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_bill_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('name', 150);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('patient_bill_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_bill_id')->constrained()->cascadeOnDelete();
            $table->uuid('request_key');
            $table->boolean('is_refund')->default(false);
            $table->string('method', 12);
            $table->decimal('amount', 12, 2);
            $table->string('reference', 60)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'request_key']);
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_bill_payments');
        Schema::dropIfExists('patient_bill_items');
        Schema::dropIfExists('patient_bills');
    }
};
