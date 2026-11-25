<?php

declare(strict_types=1);

use App\Modules\Doctors\Support\DegreeList;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('degrees', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('full_name')->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_degree', function (Blueprint $table): void {
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('degree_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);

            $table->primary(['doctor_id', 'degree_id']);
        });

        $now = now();
        $ids = [];

        $ensure = function (string $name) use (&$ids, $now): int {
            $key = mb_strtolower($name);

            return $ids[$key] ??= DB::table('degrees')->insertGetId(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
        };

        foreach (DegreeList::COMMON as $name) {
            $ensure($name);
        }

        foreach (DB::table('doctors')->get(['id', 'degrees']) as $doctor) {
            $links = [];

            foreach (DegreeList::split((string) $doctor->degrees) as $position => $name) {
                $links[$ensure($name)] = ['doctor_id' => $doctor->id, 'degree_id' => $ensure($name), 'position' => $position];
            }

            if ($links !== []) {
                DB::table('doctor_degree')->insert(array_values($links));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_degree');
        Schema::dropIfExists('degrees');
    }
};
