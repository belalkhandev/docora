<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionReferral;

final class ReferralsSection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['referrals'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionReferral::query()->where('prescription_id', $prescription->id)->delete();

        $rows = [];

        foreach ($content['referrals'] ?? [] as $referral) {
            $name = trim((string) ($referral['name'] ?? ''));
            $note = trim((string) ($referral['note'] ?? ''));

            if ($name === '' && $note === '') {
                continue;
            }

            $rows[] = [
                'prescription_id' => $prescription->id,
                'position' => count($rows),
                'name' => $name ?: null,
                'note' => $note ?: null,
            ];
        }

        if ($rows !== []) {
            PrescriptionReferral::query()->insert($rows);
        }
    }

    public function read(Prescription $prescription): array
    {
        return ['referrals' => $prescription->referrals
            ->map(fn (PrescriptionReferral $row): array => ['name' => $row->name ?? '', 'note' => $row->note ?? ''])
            ->all()];
    }
}
