<?php

namespace App\Modules\Claims\Enums;

enum RequestKind: string
{
    case Claim = 'claim';
    case Correction = 'correction';
    case Removal = 'removal';
}
