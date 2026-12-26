<?php

namespace App\Modules\Desktop\Syncers;

use Illuminate\Database\Eloquent\Model;

/** Writes a record the way devices keep it. */
interface Exporter
{
    /** @return array<string, mixed> */
    public function export(Model $model): array;

    /** The id the rest of the API knows the record by. */
    public function onlineId(Model $model): int;
}
