<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use Illuminate\Support\Facades\DB;

final class SpecialtyPacks
{
    private array $resolved = [];

    public function for(int $doctorId): array
    {
        return $this->resolved[$doctorId] ??= $this->resolve($doctorId);
    }

    public function enabled(int $doctorId, string $pack): bool
    {
        return in_array($pack, $this->for($doctorId), true);
    }

    private function resolve(int $doctorId): array
    {
        $slugs = DB::table('doctor_specialty')
            ->join('specialties', 'specialties.id', '=', 'doctor_specialty.specialty_id')
            ->where('doctor_specialty.doctor_id', $doctorId)
            ->orderBy('doctor_specialty.position')
            ->pluck('specialties.slug');

        return $slugs->flatMap(fn (string $slug): array => (array) config("docora.specialty_packs.{$slug}", []))->unique()->values()->all();
    }
}
