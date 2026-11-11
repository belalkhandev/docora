<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->timestamp('profile_paid_at')->nullable()->after('published_at');
            $table->timestamp('appointments_until')->nullable()->after('profile_paid_at');
            $table->timestamp('prescriptions_until')->nullable()->after('appointments_until');
        });

        Schema::create('doctor_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('number', 24)->unique();
            $table->string('kind', 12);
            $table->string('status', 12)->default('pending');
            $table->json('items');
            $table->decimal('total', 10, 2);
            $table->string('method', 12);
            $table->string('transaction_ref', 60);
            $table->string('note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'status']);
        });

        $until = now()->addYear();

        DB::table('doctors')->update([
            'profile_paid_at' => now(),
            'appointments_until' => $until,
            'prescriptions_until' => $until,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_invoices');

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn(['profile_paid_at', 'appointments_until', 'prescriptions_until']);
        });
    }
};
