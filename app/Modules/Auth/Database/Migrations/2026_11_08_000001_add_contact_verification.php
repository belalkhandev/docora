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
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
        });

        Schema::create('verification_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 10);
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['user_id', 'channel']);
        });

        // Accounts created before verification existed are trusted as they are.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
        DB::table('users')->whereNotNull('phone')->whereNull('phone_verified_at')->update(['phone_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('phone_verified_at');
        });
    }
};
