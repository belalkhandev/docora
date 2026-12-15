<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_doctor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16);
            // Seat link; the organization_subscriptions table and its foreign key arrive with seats in phase 4.
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->boolean('catalog_enabled')->default(true);
            $table->boolean('show_on_org_page')->default(true);
            $table->string('consent_version', 16)->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'doctor_id']);
            $table->index(['doctor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_doctor');
    }
};
