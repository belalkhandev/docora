<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A phone belongs to one sign-in, of a user or of a patient, and is forgotten with it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_tokens', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreignId('personal_access_token_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_session_id')->nullable()->after('personal_access_token_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('device_tokens', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('patient_session_id');
            $table->dropConstrainedForeignId('personal_access_token_id');
        });
    }
};
