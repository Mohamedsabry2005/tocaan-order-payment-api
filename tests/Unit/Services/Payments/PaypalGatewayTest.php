<?php

namespace Tests\Unit\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\Gateways\PaypalGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaypalGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_paypal_gateway_returns_successful_status(): void
    {
        $order = Order::factory()->create(['total' => 87.40]);

        $result = (new PaypalGateway())->process($order);

        $this->assertSame(PaymentStatus::Successful, $result->status);
        $this->assertStringStartsWith('PP-', $result->transactionId);
        $this->assertIsArray($result->gatewayResponse);
        $this->assertSame('paypal', $result->gatewayResponse['gateway']);
        $this->assertTrue($result->gatewayResponse['simulated']);
        $this->assertSame($order->id, $result->gatewayResponse['order_id']);
        $this->assertSame('87.40', $result->gatewayResponse['amount']);
    }
}
