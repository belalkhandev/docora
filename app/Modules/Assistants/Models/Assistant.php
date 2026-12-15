<?php

declare(strict_types=1);

namespace App\Modules\Assistants\Models;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Assistant extends Model
{
    protected $guarded = [];

    protected $casts = [
        'permissions' => 'array',
    ];

    public function grantedPermissions(): array
    {
        return AssistantPermission::resolve($this->permissions);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chambers(): BelongsToMany
    {
        return $this->belongsToMany(Chamber::class, 'assistant_chamber');
    }
}
