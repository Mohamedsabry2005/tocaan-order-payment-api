<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\DTOs\PaymentGatewayResult;

class CreditCardGateway implements PaymentGatewayInterface
{
    public function process(Order $order): PaymentGatewayResult
    {
        return new PaymentGatewayResult(
            status: PaymentStatus::Successful,
            transactionId: 'CC-'.strtoupper((string) str()->uuid()),
            message: 'Credit card payment processed successfully.',
            gatewayResponse: [
                'gateway' => 'credit_card',
                'simulated' => true,
                'order_id' => $order->id,
                'amount' => $order->total,
            ],
        );
    }
}
