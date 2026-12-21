<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationDoctor extends Model
{
    protected $table = 'organization_doctor';

    protected $guarded = [];

    protected $casts = [
        'status' => MembershipStatus::class,
        'catalog_enabled' => 'boolean',
        'show_on_org_page' => 'boolean',
        'appointments_enabled' => 'boolean',
        'appointment_chambers' => 'array',
        'letterhead_chambers' => 'array',
        'joined_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<OrganizationSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(OrganizationSubscription::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
