<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\OrgRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationMember extends Model
{
    protected $guarded = [];

    protected $casts = ['role' => OrgRole::class];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
