<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Desktop\Concerns\Syncable;
use Illuminate\Database\Eloquent\Model;

class RxTemplate extends Model
{
    use Syncable;

    protected $guarded = [];

    private const array PATIENT_ONLY = ['history' => true, 'vitals' => true];

    protected $casts = ['content' => 'array'];

    protected static function booted(): void
    {
        static::saving(function (self $template): void {
            $content = $template->content;

            if (is_array($content) && array_intersect_key($content, self::PATIENT_ONLY) !== []) {
                $template->content = array_diff_key($content, self::PATIENT_ONLY);
            }
        });
    }
}
