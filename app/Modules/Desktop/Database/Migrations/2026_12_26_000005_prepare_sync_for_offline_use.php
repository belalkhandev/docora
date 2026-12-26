<?php

use App\Modules\Desktop\Enums\SyncType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array TABLES = [
        'patient_vitals' => SyncType::Vital,
        'rx_dosage_defaults' => SyncType::DosageDefault,
    ];

    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->unsignedTinyInteger('protocol')->default(1)->after('app_version');
            $table->string('scope_key', 40)->nullable()->after('protocol');
        });

        Schema::table('sync_changes', function (Blueprint $table): void {
            $table->unsignedBigInteger('doctor_id')->nullable()->change();
        });

        Schema::create('sync_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->uuid('change_id');
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamp('created_at')->index();

            $table->unique(['device_id', 'change_id']);
        });

        Schema::create('sync_aliases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('syncable_type', 30);
            $table->uuid('uuid');
            $table->unsignedBigInteger('syncable_id');
            $table->timestamp('created_at')->nullable();

            $table->unique(['doctor_id', 'syncable_type', 'uuid']);
        });

        foreach (self::TABLES as $name => $type) {
            Schema::table($name, function (Blueprint $table): void {
                $table->uuid('uuid')->nullable()->after('id');
            });

            DB::table($name)->orderBy('id')->chunkById(500, function ($rows) use ($name, $type): void {
                foreach ($rows as $row) {
                    $uuid = (string) Str::uuid();

                    DB::table($name)->where('id', $row->id)->update(['uuid' => $uuid]);

                    if (($row->deleted_at ?? null) !== null) {
                        continue;
                    }

                    DB::table('sync_changes')->insert([
                        'doctor_id' => $row->doctor_id,
                        'syncable_type' => $type->value,
                        'syncable_id' => $row->id,
                        'uuid' => $uuid,
                        'operation' => 'upsert',
                        'created_at' => now(),
                    ]);
                }
            });

            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->unique('uuid', "{$name}_uuid_unique");
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::TABLES) as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->dropUnique("{$name}_uuid_unique");
                $table->dropColumn('uuid');
            });
        }

        DB::table('sync_changes')->whereNull('doctor_id')->orWhereIn('syncable_type', array_map(fn (SyncType $type): string => $type->value, array_values(self::TABLES)))->delete();

        Schema::table('sync_changes', function (Blueprint $table): void {
            $table->unsignedBigInteger('doctor_id')->nullable(false)->change();
        });

        Schema::dropIfExists('sync_aliases');
        Schema::dropIfExists('sync_receipts');

        Schema::table('devices', function (Blueprint $table): void {
            $table->dropColumn(['protocol', 'scope_key']);
        });
    }
};
