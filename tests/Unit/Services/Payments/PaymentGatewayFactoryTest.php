<?php

namespace Tests\Unit\Services\Payments;

use App\Enums\PaymentMethod;
use App\Services\Payments\Gateways\CreditCardGateway;
use App\Services\Payments\Gateways\PaypalGateway;
use App\Services\Payments\PaymentGatewayFactory;
use PHPUnit\Framework\TestCase;

class PaymentGatewayFactoryTest extends TestCase
{
    public function test_factory_returns_credit_card_gateway_for_credit_card_method(): void
    {
        $gateway = (new PaymentGatewayFactory())->make(PaymentMethod::CreditCard);

        $this->assertInstanceOf(CreditCardGateway::class, $gateway);
    }

    public function test_factory_returns_paypal_gateway_for_paypal_method(): void
    {
        $gateway = (new PaymentGatewayFactory())->make(PaymentMethod::Paypal);

        $this->assertInstanceOf(PaypalGateway::class, $gateway);
    }
}
