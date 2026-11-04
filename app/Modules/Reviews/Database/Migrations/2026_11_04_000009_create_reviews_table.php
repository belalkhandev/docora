<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('patient_name', 120);
            $table->string('phone', 20);
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->boolean('verified')->default(false);
            $table->string('status', 10)->default('published');
            $table->timestamps();

            $table->unique(['doctor_id', 'phone']);
            $table->index(['doctor_id', 'status', 'created_at']);
            $table->index(['doctor_id', 'status', 'rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
