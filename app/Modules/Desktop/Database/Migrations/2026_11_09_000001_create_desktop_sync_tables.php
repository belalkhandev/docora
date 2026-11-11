<?php

declare(strict_types=1);

use App\Modules\Desktop\Enums\SyncType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array TABLES = [
        'patients' => SyncType::Patient,
        'appointments' => SyncType::Appointment,
        'rx_templates' => SyncType::RxTemplate,
        'rx_settings' => SyncType::RxSetting,
        'prescriptions' => SyncType::Prescription,
    ];

    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->uuid('uid');
            $table->string('code', 4)->unique();
            $table->string('name', 120);
            $table->string('platform', 40)->nullable();
            $table->string('app_version', 20)->nullable();
            $table->unsignedBigInteger('token_id')->nullable();
            $table->unsignedBigInteger('cursor')->default(0);
            $table->json('pending')->nullable();
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_pulled_at')->nullable();
            $table->timestamp('last_pushed_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'uid']);
            $table->index('doctor_id');
        });

        Schema::create('sync_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('syncable_type', 30);
            $table->unsignedBigInteger('syncable_id');
            $table->uuid('uuid');
            $table->string('operation', 10);
            $table->unsignedBigInteger('origin_device_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['doctor_id', 'id']);
            $table->index(['syncable_type', 'syncable_id']);
        });

        foreach (self::TABLES as $name => $type) {
            Schema::table($name, function (Blueprint $table): void {
                $table->uuid('uuid')->nullable()->after('id');
            });

            DB::table($name)->orderBy('id')->chunkById(500, function ($rows) use ($name, $type): void {
                foreach ($rows as $row) {
                    $uuid = (string) Str::uuid();
                    DB::table($name)->where('id', $row->id)->update(['uuid' => $uuid]);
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

        Schema::dropIfExists('sync_changes');
        Schema::dropIfExists('devices');
    }
};
