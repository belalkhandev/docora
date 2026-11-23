<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxExamBreast;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Sections\Concerns\NormalizesInput;
use App\Modules\Prescriptions\Support\RxDefaults;

final readonly class BreastExaminationSection implements SpecialtyPackSection
{
    use NormalizesInput;

    private const array SIDES = ['left', 'right'];

    private const array FLAGS = [
        'lump', 'lump_uoq', 'lump_loq', 'lump_uiq', 'lump_liq',
        'nipple_retraction', 'nipple_erosion', 'nipple_crack', 'nipple_discoloration',
        'node_pectoral', 'node_medial', 'node_lateral', 'node_apical',
    ];

    private const array FINDINGS = [
        'margin' => ['lump_margin', 'margin_id', 'margin'],
        'temperature' => ['lump_temperature', 'temperature_id', 'temperature'],
        'skin' => ['lump_skin', 'skin_id', 'skin'],
        'consistency' => ['lump_consistency', 'consistency_id', 'consistency'],
        'mobility' => ['lump_mobility', 'mobility_id', 'mobility'],
        'nipple_other' => ['nipple', 'nipple_other_id', 'nippleOther'],
        'lymph_other' => ['lymph', 'lymph_other_id', 'lymphOther'],
    ];

    public function __construct(private CatalogRepository $catalog) {}

    public function pack(): string
    {
        return 'gynecology';
    }

    public function relations(): array
    {
        return array_map(fn (array $finding): string => "examBreasts.{$finding[2]}", array_values(self::FINDINGS));
    }

    public function write(Prescription $prescription, array $content): void
    {
        RxExamBreast::query()->where('prescription_id', $prescription->id)->delete();

        $rows = [];

        foreach (self::SIDES as $side) {
            $input = [...RxDefaults::content()['breastExam'][$side], ...($content['breastExam'][$side] ?? [])];
            $row = $this->row($prescription->doctor_id, $input);

            if (array_filter($row, fn (mixed $value): bool => $value !== null && $value !== false) !== []) {
                $rows[] = ['prescription_id' => $prescription->id, 'side' => $side, ...$row];
            }
        }

        if ($rows !== []) {
            RxExamBreast::query()->insert($rows);
        }
    }

    public function read(Prescription $prescription): array
    {
        $breast = RxDefaults::content()['breastExam'];

        foreach ($prescription->examBreasts as $row) {
            $side = [
                'lump_size' => $this->show($row->lump_size),
                'lump_size_unit' => $row->lump_size_unit ?? '',
                'node_count' => (string) $row->node_count,
                'node_size' => $this->show($row->node_size),
                'node_size_unit' => $row->node_size_unit ?? '',
                'note' => $row->note ?? '',
            ];

            foreach (self::FLAGS as $flag) {
                $side[$flag] = (bool) $row->{$flag};
            }

            foreach (self::FINDINGS as $field => [, , $relation]) {
                $side[$field] = $row->{$relation}?->label() ?? '';
            }

            $breast[$row->side] = $side;
        }

        return ['breastExam' => $breast];
    }

    private function row(int $doctorId, array $input): array
    {
        $row = [
            'lump_size' => $this->decimal($input['lump_size']),
            'lump_size_unit' => $this->choice($input['lump_size_unit'], ['mm', 'cm']),
            'node_count' => $this->integer($input['node_count']),
            'node_size' => $this->decimal($input['node_size']),
            'node_size_unit' => $this->choice($input['node_size_unit'], ['mm', 'cm']),
            'note' => $this->text($input['note']),
        ];

        foreach (self::FLAGS as $flag) {
            $row[$flag] = (bool) $input[$flag];
        }

        foreach (self::FINDINGS as $field => [$kind, $column]) {
            $text = $this->text($input[$field]);
            $row[$column] = $text === null
                ? null
                : ($this->catalog->resolve(CatalogKind::ExamFinding, $doctorId, [$text], ['kind' => $kind])[mb_strtolower($text)] ?? null);
        }

        return $row;
    }
}
