<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->string('name', 150);
            $table->string('name_bn', 150)->nullable();
            $table->string('slug', 120)->unique();
            $table->string('status', 20)->default('pending');
            $table->foreignId('hospital_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('trade_license_no', 60)->nullable();
            $table->string('dgda_license_no', 60)->nullable();
            $table->string('logo_path')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
