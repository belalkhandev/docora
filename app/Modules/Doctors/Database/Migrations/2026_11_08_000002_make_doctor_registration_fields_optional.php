<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->string('gender', 10)->nullable()->after('last_name');
            $table->unsignedBigInteger('specialty_id')->nullable()->change();
            $table->string('degrees')->default('')->change();
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn('gender');
            $table->unsignedBigInteger('specialty_id')->nullable(false)->change();
            $table->string('degrees')->default(null)->change();
        });
    }
};
