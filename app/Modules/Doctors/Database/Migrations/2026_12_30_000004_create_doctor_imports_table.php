<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 60);
            $table->string('source_key', 150);
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_url', 500)->nullable();
            $table->string('photo_url', 500)->nullable();
            $table->string('photo_error', 500)->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_imports');
    }
};
