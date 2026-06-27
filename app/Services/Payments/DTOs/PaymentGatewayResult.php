<?php

namespace App\Services\Payments\DTOs;

use App\Enums\PaymentStatus;

final readonly class PaymentGatewayResult
{
    public function __construct(
        public PaymentStatus $status,
        public string $transactionId,
        public string $message,
        public array $gatewayResponse = [],
    ) {
    }
}
