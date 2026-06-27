<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\DTOs\PaymentGatewayResult;

class PaypalGateway implements PaymentGatewayInterface
{
    public function process(Order $order): PaymentGatewayResult
    {
        return new PaymentGatewayResult(
            status: PaymentStatus::Successful,
            transactionId: 'PP-'.strtoupper((string) str()->uuid()),
            message: 'PayPal payment processed successfully.',
            gatewayResponse: [
                'gateway' => 'paypal',
                'simulated' => true,
                'order_id' => $order->id,
                'amount' => $order->total,
            ],
        );
    }
}
