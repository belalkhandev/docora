<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Desktop\Concerns\Syncable;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorPatient extends Model
{
    use Syncable;

    public const array PERSONAL = ['code', 'weight', 'height', 'allergies', 'conditions', 'email', 'city', 'address', 'guardian_name', 'guardian_phone', 'notes'];

    protected $table = 'doctor_patient';

    protected $guarded = [];

    protected $casts = [
        'allergies' => 'array',
        'conditions' => 'array',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
