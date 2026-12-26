<?php

namespace App\Modules\Desktop\Models;

use Illuminate\Database\Eloquent\Model;

/** A device's uuid for a record that turned out to exist on the server already, under another uuid. */
class SyncAlias extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];
}
