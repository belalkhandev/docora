<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxExamGynae;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Sections\Concerns\NormalizesInput;
use App\Modules\Prescriptions\Support\RxDefaults;

final readonly class GynaeExaminationSection implements SpecialtyPackSection
{
    use NormalizesInput;

    private const array FINDINGS = [
        'presentation' => ['presentation', 'presentation_id', 'presentation'],
        'cervix' => ['cervix', 'cervix_id', 'cervix'],
        'membrane' => ['membrane', 'membrane_id', 'membrane'],
        'speculum_cervix' => ['cervix', 'speculum_cervix_id', 'speculumCervix'],
        'fornices' => ['fornices', 'fornices_id', 'fornices'],
    ];

    public function __construct(private CatalogRepository $catalog) {}

    public function pack(): string
    {
        return 'gynecology';
    }

    public function relations(): array
    {
        return array_map(fn (array $finding): string => "examGynae.{$finding[2]}", array_values(self::FINDINGS));
    }

    public function write(Prescription $prescription, array $content): void
    {
        RxExamGynae::query()->where('prescription_id', $prescription->id)->delete();

        $input = [...RxDefaults::content()['gynaeExam'], ...($content['gynaeExam'] ?? [])];

        $row = [
            'sfh' => $this->integer($input['sfh']),
            'fetal_movement' => $this->choice($input['fetal_movement'], ['present', 'absent']),
            'fhs_status' => $this->choice($input['fhs_status'], ['present', 'absent']),
            'fhs_rate' => $this->integer($input['fhs_rate']),
            'os' => $this->text($input['os']),
            'effacement' => $this->text($input['effacement']),
            'station' => $this->text($input['station']),
            'abdomen_status' => $this->choice($input['abdomen_status'], ['nad', 'abnormal']),
            'abdomen_uterus_size' => $this->integer($input['abdomen_uterus_size']),
            'abdomen_uterus_unit' => $this->choice($input['abdomen_uterus_unit'], ['week', 'cm']),
            'abdomen_uterus_note' => $this->text($input['abdomen_uterus_note']),
            'abdomen_lump' => $this->text($input['abdomen_lump']),
            'pv_inspection' => $this->choice($input['pv_inspection'], ['normal', 'abnormal']),
            'bimanual_uterus_size' => $this->integer($input['bimanual_uterus_size']),
            'bimanual_uterus_unit' => $this->choice($input['bimanual_uterus_unit'], ['week', 'cm']),
            'bimanual_uterus_note' => $this->text($input['bimanual_uterus_note']),
            'cmt' => $this->choice($input['cmt'], ['positive', 'negative']),
            'bleeding' => $this->choice($input['bleeding'], ['present', 'absent']),
            'wound_status' => $this->choice($input['wound_status'], ['healthy', 'infected']),
            'wound_note' => $this->text($input['wound_note']),
            'other_findings' => $this->text($input['other_findings']),
        ];

        $findings = $this->findings($prescription->doctor_id, $input);
        $row = [...$row, ...$findings];

        if (array_filter($row, fn (mixed $value): bool => $value !== null) !== []) {
            RxExamGynae::query()->insert(['prescription_id' => $prescription->id, ...$row]);
        }
    }

    public function read(Prescription $prescription): array
    {
        $row = $prescription->examGynae;

        if ($row === null) {
            return [];
        }

        $exam = [
            'sfh' => (string) $row->sfh,
            'fetal_movement' => $row->fetal_movement ?? '',
            'fhs_status' => $row->fhs_status ?? '',
            'fhs_rate' => (string) $row->fhs_rate,
            'os' => $row->os ?? '',
            'effacement' => $row->effacement ?? '',
            'station' => $row->station ?? '',
            'abdomen_status' => $row->abdomen_status ?? '',
            'abdomen_uterus_size' => (string) $row->abdomen_uterus_size,
            'abdomen_uterus_unit' => $row->abdomen_uterus_unit ?? '',
            'abdomen_uterus_note' => $row->abdomen_uterus_note ?? '',
            'abdomen_lump' => $row->abdomen_lump ?? '',
            'pv_inspection' => $row->pv_inspection ?? '',
            'bimanual_uterus_size' => (string) $row->bimanual_uterus_size,
            'bimanual_uterus_unit' => $row->bimanual_uterus_unit ?? '',
            'bimanual_uterus_note' => $row->bimanual_uterus_note ?? '',
            'cmt' => $row->cmt ?? '',
            'bleeding' => $row->bleeding ?? '',
            'wound_status' => $row->wound_status ?? '',
            'wound_note' => $row->wound_note ?? '',
            'other_findings' => $row->other_findings ?? '',
        ];

        foreach (self::FINDINGS as $field => [, , $relation]) {
            $exam[$field] = $row->{$relation}?->label() ?? '';
        }

        return ['gynaeExam' => $exam];
    }

    private function findings(int $doctorId, array $input): array
    {
        $ids = [];

        foreach (self::FINDINGS as $field => [$kind, $column]) {
            $text = $this->text($input[$field]);
            $ids[$column] = $text === null
                ? null
                : ($this->catalog->resolve(CatalogKind::ExamFinding, $doctorId, [$text], ['kind' => $kind])[mb_strtolower($text)] ?? null);
        }

        return $ids;
    }
}
