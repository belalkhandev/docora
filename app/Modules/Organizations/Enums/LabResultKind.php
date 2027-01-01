<?php

namespace App\Modules\Organizations\Enums;

enum LabResultKind: string
{
    case Number = 'number';
    case Choice = 'choice';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Number => 'Number',
            self::Choice => 'Choice',
            self::Text => 'Text',
        };
    }
}
