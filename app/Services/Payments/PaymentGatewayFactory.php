<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\Gateways\CreditCardGateway;
use App\Services\Payments\Gateways\PaypalGateway;
use InvalidArgumentException;

class PaymentGatewayFactory
{
    public function make(PaymentMethod $paymentMethod): PaymentGatewayInterface
    {
        return match ($paymentMethod) {
            PaymentMethod::CreditCard => new CreditCardGateway(),
            PaymentMethod::Paypal => new PaypalGateway(),
            default => throw new InvalidArgumentException('Unsupported payment gateway.'),
        };
    }
}
