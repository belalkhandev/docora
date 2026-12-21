<?php

namespace App\Modules\Prescriptions\Models;

class RxHistoryGynecology extends PrescriptionRow
{
    protected $table = 'rx_history_gynecology';

    protected $casts = ['lmp' => 'date:Y-m-d', 'edd' => 'date:Y-m-d'];
}
