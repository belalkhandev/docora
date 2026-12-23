<?php

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    public const array SHARED = ['name', 'phone', 'age', 'gender', 'date_of_birth', 'blood_group'];

    protected $guarded = [];

    protected $casts = [
        'date_of_birth' => 'date:Y-m-d',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(DoctorPatient::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /**
     * Overlay the given doctor's own record (code, vitals, notes) onto this shared patient.
     */
    public function forDoctor(int $doctorId): static
    {
        $link = $this->links->firstWhere('doctor_id', $doctorId)
            ?? DoctorPatient::withTrashed()->where('patient_id', $this->getKey())->where('doctor_id', $doctorId)->firstOrFail();

        foreach (DoctorPatient::PERSONAL as $field) {
            $this->setAttribute($field, $link->getAttribute($field));
        }

        $this->syncOriginal();

        return $this;
    }
}
