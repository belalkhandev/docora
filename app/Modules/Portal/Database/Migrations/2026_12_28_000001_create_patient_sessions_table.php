<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('token_hash', 64)->unique();
            $table->string('device_name', 100)->nullable();
            $table->timestamp('last_used_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_sessions');
    }
};
