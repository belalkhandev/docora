<?php

namespace App\Modules\Organizations\Support;

use Carbon\CarbonImmutable;

/** What a bill made without internet brings along: the number on its temporary receipt, and when it was made. */
final readonly class OfflineBill
{
    public function __construct(
        public string $temporaryNumber,
        public CarbonImmutable $madeAt,
        public ?string $doctorName = null,
    ) {}
}
