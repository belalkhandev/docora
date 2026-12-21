<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationMember extends Model
{
    protected $guarded = [];

    protected $casts = ['role' => OrgRole::class, 'permissions' => 'array'];

    /** @return list<OrgPermission> */
    public function effectivePermissions(): array
    {
        return $this->role->effectivePermissions($this->permissions);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
