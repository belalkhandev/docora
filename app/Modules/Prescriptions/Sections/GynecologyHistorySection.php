<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxHistoryGynecology;
use App\Modules\Prescriptions\Sections\Concerns\NormalizesInput;
use App\Modules\Prescriptions\Support\Duration;
use App\Modules\Prescriptions\Support\RxDefaults;

final class GynecologyHistorySection implements CarriesForward, SpecialtyPackSection
{
    use NormalizesInput;

    public function pack(): string
    {
        return 'gynecology';
    }

    public function relations(): array
    {
        return ['historyGynecology'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        RxHistoryGynecology::query()->where('prescription_id', $prescription->id)->delete();

        $input = [...RxDefaults::content()['gynaeHistory'], ...($content['gynaeHistory'] ?? [])];
        $lastChild = Duration::parse((string) $input['last_child_age']);

        $row = [
            'cycle_type' => $this->choice($input['cycle_type'], ['regular', 'irregular', 'menopause', 'pregnant']),
            'cycle_note' => $this->text($input['cycle_note']),
            'menstrual_days' => $this->integer($input['menstrual_days']),
            'cycle_days' => $this->integer($input['cycle_days']),
            'menarche_age' => $this->integer($input['menarche_age']),
            'menopause_age' => $this->integer($input['menopause_age']),
            'lmp' => $this->date($input['lmp']),
            'lmp_note' => $this->text($input['lmp_note']),
            'edd' => $this->date($input['edd']),
            'edd_note' => $this->text($input['edd_note']),
            'marital_status' => $this->choice($input['marital_status'], ['married', 'unmarried', 'widowed', 'divorced', 'separated']),
            'married_years' => $this->integer($input['married_years']),
            'married_months' => $this->integer($input['married_months']),
            'gravida' => $this->integer($input['gravida']),
            'para_term' => $this->integer($input['para_term']),
            'para_preterm' => $this->integer($input['para_preterm']),
            'abortions' => $this->integer($input['abortions']),
            'living_children' => $this->integer($input['living_children']),
            'last_child_age' => $lastChild->value,
            'last_child_age_type' => $lastChild->type?->value,
            'last_child_age_text' => $lastChild->text,
            'obstetric_note' => $this->text($input['obstetric_note']),
            'contraception_method' => $this->choice($input['contraception_method'], ['barrier', 'pill', 'injectable', 'iud', 'implant', 'natural', 'btl', 'vasectomy', 'none']),
            'contraception_note' => $this->text($input['contraception_note']),
        ];

        if (array_filter($row, fn (mixed $value): bool => $value !== null) !== []) {
            RxHistoryGynecology::query()->insert(['prescription_id' => $prescription->id, ...$row]);
        }
    }

    public function read(Prescription $prescription): array
    {
        $row = $prescription->historyGynecology;

        if ($row === null) {
            return [];
        }

        return ['gynaeHistory' => [
            'cycle_type' => $row->cycle_type ?? '',
            'cycle_note' => $row->cycle_note ?? '',
            'menstrual_days' => (string) $row->menstrual_days,
            'cycle_days' => (string) $row->cycle_days,
            'menarche_age' => (string) $row->menarche_age,
            'menopause_age' => (string) $row->menopause_age,
            'lmp' => $row->lmp?->toDateString() ?? '',
            'lmp_note' => $row->lmp_note ?? '',
            'edd' => $row->edd?->toDateString() ?? '',
            'edd_note' => $row->edd_note ?? '',
            'marital_status' => $row->marital_status ?? '',
            'married_years' => (string) $row->married_years,
            'married_months' => (string) $row->married_months,
            'gravida' => (string) $row->gravida,
            'para_term' => (string) $row->para_term,
            'para_preterm' => (string) $row->para_preterm,
            'abortions' => (string) $row->abortions,
            'living_children' => (string) $row->living_children,
            'last_child_age' => Duration::fromColumns($row->last_child_age, $row->last_child_age_type, $row->last_child_age_text)->label(),
            'obstetric_note' => $row->obstetric_note ?? '',
            'contraception_method' => $row->contraception_method ?? '',
            'contraception_note' => $row->contraception_note ?? '',
        ]];
    }
}
