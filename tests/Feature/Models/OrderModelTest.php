<?php

namespace Tests\Feature\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_many_orders(): void
    {
        $user = User::factory()->create();
        $orders = Order::factory()->count(2)->for($user)->create();

        $this->assertCount(2, $user->orders);
        $this->assertTrue($user->orders->contains($orders->first()));
    }

    public function test_order_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create();

        $this->assertTrue($order->user->is($user));
    }

    public function test_order_has_many_order_items(): void
    {
        $order = Order::factory()->create();
        $items = OrderItem::factory()->count(2)->for($order)->create();

        $this->assertCount(2, $order->orderItems);
        $this->assertTrue($order->orderItems->contains($items->first()));
    }

    public function test_order_has_many_payments(): void
    {
        $order = Order::factory()->create();
        $payments = Payment::factory()->count(2)->for($order)->create();

        $this->assertCount(2, $order->payments);
        $this->assertTrue($order->payments->contains($payments->first()));
    }

    public function test_order_status_is_cast_to_enum(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Confirmed,
        ]);

        $this->assertInstanceOf(OrderStatus::class, $order->status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
    }

    public function test_payment_status_is_cast_to_enum(): void
    {
        $payment = Payment::factory()->create([
            'status' => PaymentStatus::Successful,
        ]);

        $this->assertInstanceOf(PaymentStatus::class, $payment->status);
        $this->assertSame(PaymentStatus::Successful, $payment->status);
    }

    public function test_payment_method_is_cast_to_enum(): void
    {
        $payment = Payment::factory()->create([
            'payment_method' => PaymentMethod::Paypal,
        ]);

        $this->assertInstanceOf(PaymentMethod::class, $payment->payment_method);
        $this->assertSame(PaymentMethod::Paypal, $payment->payment_method);
    }
}
