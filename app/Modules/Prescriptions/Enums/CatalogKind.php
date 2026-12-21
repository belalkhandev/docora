<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Enums;

use App\Modules\Prescriptions\Models\Catalog\Advice;
use App\Modules\Prescriptions\Models\Catalog\Allergy;
use App\Modules\Prescriptions\Models\Catalog\CatalogItem;
use App\Modules\Prescriptions\Models\Catalog\Complaint;
use App\Modules\Prescriptions\Models\Catalog\Diagnosis;
use App\Modules\Prescriptions\Models\Catalog\ExamFinding;
use App\Modules\Prescriptions\Models\Catalog\Examination;
use App\Modules\Prescriptions\Models\Catalog\Frequency;
use App\Modules\Prescriptions\Models\Catalog\Instruction;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Catalog\Lifestyle;
use App\Modules\Prescriptions\Models\Catalog\Observation;
use App\Modules\Prescriptions\Models\Catalog\Surgery;
use App\Modules\Prescriptions\Models\Catalog\Unit;

enum CatalogKind: string
{
    case Complaint = 'complaint';
    case Diagnosis = 'diagnosis';
    case Investigation = 'investigation';
    case Advice = 'advice';
    case Examination = 'examination';
    case Frequency = 'frequency';
    case Instruction = 'instruction';
    case Allergy = 'allergy';
    case Surgery = 'surgery';
    case Lifestyle = 'lifestyle';
    case Unit = 'unit';
    case Observation = 'observation';
    case ExamFinding = 'exam_finding';

    /** @return list<self> the lists people manage by hand */
    public static function managed(): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind): bool => $kind !== self::ExamFinding));
    }

    public function plural(): string
    {
        return match ($this) {
            self::Complaint => 'Complaints',
            self::Diagnosis => 'Diagnoses',
            self::Investigation => 'Investigations',
            self::Advice => 'Advice',
            self::Examination => 'Examinations',
            self::Frequency => 'Doses',
            self::Instruction => 'Dose instructions',
            self::Allergy => 'Allergies',
            self::Surgery => 'Surgeries',
            self::Lifestyle => 'Lifestyles',
            self::Unit => 'Test units',
            self::Observation => 'Observations',
            self::ExamFinding => 'Exam findings',
        };
    }

    /** @return list<array{string, string}> every prescription table and column that points to this list */
    public function usages(): array
    {
        return match ($this) {
            self::Complaint => [['prescription_complaints', 'complaint_id']],
            self::Diagnosis => [['prescription_diagnoses', 'diagnosis_id'], ['rx_history_conditions', 'diagnosis_id'], ['rx_history_family', 'diagnosis_id']],
            self::Investigation => [['prescription_investigations', 'investigation_id'], ['rx_history_investigations', 'investigation_id']],
            self::Advice => [['prescription_advices', 'advice_id'], ['prescription_follow_up_advices', 'advice_id']],
            self::Examination => [['prescription_examinations', 'examination_id']],
            self::Frequency => [['prescription_medicine_dosages', 'frequency_id'], ['rx_history_medications', 'frequency_id']],
            self::Instruction => [['prescription_medicine_dosages', 'instruction_id'], ['rx_history_medications', 'instruction_id']],
            self::Allergy => [['rx_history_allergies', 'allergy_id']],
            self::Surgery => [['rx_history_surgeries', 'surgery_id']],
            self::Lifestyle => [['rx_history_lifestyles', 'lifestyle_id']],
            self::Unit => [['rx_history_investigations', 'unit_id']],
            self::Observation => [['prescription_observations', 'observation_id']],
            self::ExamFinding => [],
        };
    }

    /** @return class-string<CatalogItem> */
    public function model(): string
    {
        return match ($this) {
            self::Complaint => Complaint::class,
            self::Diagnosis => Diagnosis::class,
            self::Investigation => Investigation::class,
            self::Advice => Advice::class,
            self::Examination => Examination::class,
            self::Frequency => Frequency::class,
            self::Instruction => Instruction::class,
            self::Allergy => Allergy::class,
            self::Surgery => Surgery::class,
            self::Lifestyle => Lifestyle::class,
            self::Unit => Unit::class,
            self::Observation => Observation::class,
            self::ExamFinding => ExamFinding::class,
        };
    }
}
