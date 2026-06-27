<?php

namespace App\Services\Payments\Contracts;

use App\Models\Order;
use App\Services\Payments\DTOs\PaymentGatewayResult;

interface PaymentGatewayInterface
{
    public function process(Order $order): PaymentGatewayResult;
}
