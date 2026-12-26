<?php

use App\Modules\Desktop\Enums\SyncType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->unsignedBigInteger('doctor_id')->nullable()->change();
            $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->cascadeOnDelete();
            $table->boolean('takes_bookings')->default(false)->after('scope_key');
        });

        Schema::table('sync_changes', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable()->after('doctor_id')->constrained()->cascadeOnDelete();
            $table->index(['organization_id', 'id']);
        });

        Schema::table('patient_bills', function (Blueprint $table): void {
            $table->string('temporary_number', 16)->nullable()->after('request_key');
            $table->index(['organization_id', 'temporary_number']);
        });

        DB::table('patient_bills')->orderBy('id')->chunkById(500, function ($bills): void {
            DB::table('sync_changes')->insert($bills->map(fn ($bill): array => [
                'organization_id' => $bill->organization_id,
                'syncable_type' => SyncType::PatientBill->value,
                'syncable_id' => $bill->id,
                'uuid' => $bill->request_key,
                'operation' => 'upsert',
                'created_at' => now(),
            ])->all());
        });
    }

    public function down(): void
    {
        DB::table('sync_changes')->whereNotNull('organization_id')->delete();
        DB::table('devices')->whereNotNull('organization_id')->delete();

        Schema::table('patient_bills', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'temporary_number']);
            $table->dropColumn('temporary_number');
        });

        Schema::table('sync_changes', function (Blueprint $table): void {
            $table->dropForeign(['organization_id']);
            $table->dropIndex(['organization_id', 'id']);
            $table->dropColumn('organization_id');
        });

        Schema::table('devices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
            $table->dropColumn('takes_bookings');
            $table->unsignedBigInteger('doctor_id')->nullable(false)->change();
        });
    }
};
