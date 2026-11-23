<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Models\Doctor;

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
        $slug = Doctor::query()
            ->whereKey($doctorId)
            ->join('specialties', 'specialties.id', '=', 'doctors.specialty_id')
            ->value('specialties.slug');

        return $slug === null ? [] : (array) config("docora.specialty_packs.{$slug}", []);
    }
}
