<?php

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LabPackage extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'float', 'is_active' => 'boolean'];

    /** @return BelongsToMany<LabTest, $this> */
    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(LabTest::class)->orderBy('lab_tests.name');
    }
}
