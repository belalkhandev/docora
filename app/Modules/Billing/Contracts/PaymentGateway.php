<?php

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\Data\GatewayStatus;

interface PaymentGateway
{
    public function enabled(): bool;

    /**
     * Open a payment and return the address of the page where the customer pays.
     *
     * @param  array{name: string, email: string, phone: string, address: string, city: string}  $customer
     */
    public function start(string $reference, float $amount, string $product, array $customer, string $returnUrl): string;

    public function status(string $reference): GatewayStatus;
}
