<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationActivity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'organization_activity';

    protected $guarded = [];

    protected $casts = ['meta' => 'array'];
}
