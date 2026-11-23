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
