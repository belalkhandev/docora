<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chambers', function (Blueprint $table): void {
            $table->unsignedInteger('fee')->nullable()->change();
            $table->string('hours_note')->nullable()->after('schedule');
        });
    }

    public function down(): void
    {
        DB::table('chambers')->whereNull('fee')->update(['fee' => 0]);

        Schema::table('chambers', function (Blueprint $table): void {
            $table->unsignedInteger('fee')->nullable(false)->change();
            $table->dropColumn('hours_note');
        });
    }
};
