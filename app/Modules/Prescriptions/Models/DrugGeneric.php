<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

class DrugGeneric extends Model
{
    public const array SECTIONS = ['Indications', 'Dosage & Administration', 'Contraindications', 'Side Effects', 'Interaction', 'Precautions & Warnings', 'Pregnancy & Lactation', 'Therapeutic Class'];

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['classes' => 'array', 'sections' => 'array'];
}
