<?php

declare(strict_types=1);

use App\Modules\Prescriptions\Support\PrescriptionRef;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->string('ref', 12)->nullable()->unique();
        });

        DB::table('prescriptions')->select('id')->orderBy('id')->chunkById(500, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('prescriptions')->where('id', $row->id)->update(['ref' => PrescriptionRef::unused()]);
            }
        });

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->string('ref', 12)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropUnique(['ref']);
            $table->dropColumn('ref');
        });
    }
};
