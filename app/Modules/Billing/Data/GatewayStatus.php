<?php

namespace App\Modules\Billing\Data;

final readonly class GatewayStatus
{
    public function __construct(public bool $paid, public string $status, public ?float $amount, public ?string $gatewayReference) {}
}
