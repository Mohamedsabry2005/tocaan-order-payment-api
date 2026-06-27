<?php

namespace Tests\Unit\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\Gateways\CreditCardGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditCardGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_card_gateway_returns_successful_status(): void
    {
        $order = Order::factory()->create(['total' => 45.55]);

        $result = (new CreditCardGateway())->process($order);

        $this->assertSame(PaymentStatus::Successful, $result->status);
        $this->assertStringStartsWith('CC-', $result->transactionId);
        $this->assertIsArray($result->gatewayResponse);
        $this->assertSame('credit_card', $result->gatewayResponse['gateway']);
        $this->assertTrue($result->gatewayResponse['simulated']);
        $this->assertSame($order->id, $result->gatewayResponse['order_id']);
        $this->assertSame('45.55', $result->gatewayResponse['amount']);
    }
}
