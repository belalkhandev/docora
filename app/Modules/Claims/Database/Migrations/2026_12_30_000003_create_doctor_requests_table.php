<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('doctor_name');
            $table->string('kind', 20);
            $table->string('status', 20)->default('pending');
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('registration_number', 40)->nullable();
            $table->string('certificate_path')->nullable();
            $table->text('message')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_requests');
    }
};
