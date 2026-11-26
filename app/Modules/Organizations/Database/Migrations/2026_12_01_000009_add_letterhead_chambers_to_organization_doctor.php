<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_doctor', function (Blueprint $table): void {
            // The doctor's chambers whose prescriptions print on this organization's letterhead.
            $table->json('letterhead_chambers')->nullable()->after('show_on_org_page');
        });
    }

    public function down(): void
    {
        Schema::table('organization_doctor', function (Blueprint $table): void {
            $table->dropColumn('letterhead_chambers');
        });
    }
};
