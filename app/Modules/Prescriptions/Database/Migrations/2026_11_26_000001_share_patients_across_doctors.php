<?php

declare(strict_types=1);

use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array PERSONAL = ['code', 'uuid', 'weight', 'height', 'allergies', 'conditions', 'email', 'city', 'address', 'guardian_name', 'guardian_phone', 'notes'];

    public function up(): void
    {
        Schema::create('doctor_patient', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('weight', 10)->nullable();
            $table->string('height', 10)->nullable();
            $table->json('allergies')->nullable();
            $table->json('conditions')->nullable();
            $table->string('email')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('address')->nullable();
            $table->string('guardian_name', 120)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'patient_id']);
            $table->unique(['doctor_id', 'code']);
        });

        DB::statement('INSERT INTO doctor_patient (id, uuid, doctor_id, patient_id, code, weight, height, allergies, conditions, email, city, address, guardian_name, guardian_phone, notes, created_at, updated_at)
            SELECT id, uuid, doctor_id, id, code, weight, height, allergies, conditions, email, city, address, guardian_name, guardian_phone, notes, created_at, updated_at FROM patients');

        Schema::table('patients', function (Blueprint $table): void {
            $table->unsignedBigInteger('parent_id')->nullable()->after('id');
        });

        $this->merge();

        Schema::table('patients', function (Blueprint $table): void {
            $table->dropForeign(['doctor_id']);
            $table->dropUnique(['doctor_id', 'code']);
            $table->dropIndex(['doctor_id', 'phone']);
            $table->dropIndex(['doctor_id', 'name']);
            $table->dropUnique('patients_uuid_unique');
        });

        Schema::table('patients', function (Blueprint $table): void {
            $table->dropColumn(['doctor_id', ...self::PERSONAL]);
        });

        Schema::table('patients', function (Blueprint $table): void {
            $table->foreign('parent_id')->references('id')->on('patients')->nullOnDelete();
            $table->index('phone');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Sharing patients across doctors cannot be reversed.');
    }

    private function merge(): void
    {
        $canonical = [];
        $roots = [];

        DB::table('patients')->orderBy('id')->select(['id', 'name', 'phone'])->each(function (object $row) use (&$canonical, &$roots): void {
            $phone = $row->phone === null ? null : (SmsNumbers::normalize($row->phone) ?? (preg_replace('/\D+/', '', $row->phone) ?: null));
            $name = mb_strtolower(trim($row->name));

            if ($phone === null) {
                return;
            }

            $key = $phone.'|'.$name;

            if (isset($canonical[$key])) {
                $this->absorb((int) $row->id, $canonical[$key]);

                return;
            }

            $canonical[$key] = (int) $row->id;
            $root = $roots[$phone] ??= (int) $row->id;

            DB::table('patients')->where('id', $row->id)->update([
                'phone' => $phone,
                'parent_id' => $root === (int) $row->id ? null : $root,
            ]);
        });
    }

    private function absorb(int $duplicate, int $keep): void
    {
        DB::table('prescriptions')->where('patient_id', $duplicate)->update(['patient_id' => $keep]);

        $link = DB::table('doctor_patient')->where('patient_id', $duplicate)->first();

        if ($link !== null) {
            if (DB::table('doctor_patient')->where('doctor_id', $link->doctor_id)->where('patient_id', $keep)->exists()) {
                DB::table('doctor_patient')->where('id', $link->id)->delete();

                if (Schema::hasTable('sync_changes')) {
                    DB::table('sync_changes')->where('syncable_type', 'patient')->where('syncable_id', $link->id)->delete();
                }
            } else {
                DB::table('doctor_patient')->where('id', $link->id)->update(['patient_id' => $keep]);
            }
        }

        DB::table('patients')->where('id', $duplicate)->delete();
    }
};
