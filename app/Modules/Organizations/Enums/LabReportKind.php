<?php

namespace App\Modules\Organizations\Enums;

enum LabReportKind: string
{
    case Values = 'values';
    case Text = 'text';
    case File = 'file';

    public function label(): string
    {
        return match ($this) {
            self::Values => 'Values with normal ranges',
            self::Text => 'Written findings',
            self::File => 'Uploaded file',
        };
    }
}
