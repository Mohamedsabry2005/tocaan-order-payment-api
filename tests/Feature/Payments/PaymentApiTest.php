<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_process_credit_card_payment_for_confirmed_own_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'status' => OrderStatus::Confirmed,
            'total' => 125.55,
        ]);

        $response = $this->actingAsApiUser($user)
            ->postJson("/api/v1/orders/{$order->id}/payments", [
                'payment_method' => PaymentMethod::CreditCard->value,
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Payment processed successfully.')
            ->assertJsonPath('data.payment.order_id', $order->id)
            ->assertJsonPath('data.payment.payment_method', PaymentMethod::CreditCard->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::Successful->value)
            ->assertJsonPath('data.payment.gateway_response.gateway', PaymentMethod::CreditCard->value)
            ->assertJsonPath('data.payment.gateway_response.simulated', true)
            ->assertJsonPath('data.payment.gateway_response.order_id', $order->id)
            ->assertJsonPath('data.payment.gateway_response.amount', '125.55');

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method' => PaymentMethod::CreditCard->value,
            'status' => PaymentStatus::Successful->value,
        ]);
    }

    public function test_authenticated_user_can_process_paypal_payment_for_confirmed_own_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'status' => OrderStatus::Confirmed,
            'total' => 80.00,
        ]);

        $response = $this->actingAsApiUser($user)
            ->postJson("/api/v1/orders/{$order->id}/payments", [
                'payment_method' => PaymentMethod::Paypal->value,
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.payment.payment_method', PaymentMethod::Paypal->value)
            ->assertJsonPath('data.payment.status', PaymentStatus::Successful->value)
            ->assertJsonPath('data.payment.gateway_response.gateway', PaymentMethod::Paypal->value)
            ->assertJsonPath('data.payment.gateway_response.order_id', $order->id)
            ->assertJsonPath('data.payment.gateway_response.amount', '80.00');
    }

    public function test_payment_cannot_be_processed_for_pending_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'status' => OrderStatus::Pending,
        ]);

        $this->actingAsApiUser($user)
            ->postJson("/api/v1/orders/{$order->id}/payments", [
                'payment_method' => PaymentMethod::CreditCard->value,
            ])
            ->assertStatus(Response::HTTP_CONFLICT)
            ->assertContent('{"message":"Payment can only be processed for confirmed orders.","errors":{}}');
    }

    public function test_payment_cannot_be_processed_for_cancelled_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'status' => OrderStatus::Cancelled,
        ]);

        $this->actingAsApiUser($user)
            ->postJson("/api/v1/orders/{$order->id}/payments", [
                'payment_method' => PaymentMethod::CreditCard->value,
            ])
            ->assertStatus(Response::HTTP_CONFLICT)
            ->assertContent('{"message":"Payment can only be processed for confirmed orders.","errors":{}}');
    }

    public function test_unauthenticated_user_cannot_process_payment(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Confirmed,
        ]);

        $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => PaymentMethod::CreditCard->value,
        ])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertExactJson([
                'message' => 'Unauthenticated.',
                'errors' => [],
            ]);
    }

    public function test_user_cannot_process_payment_for_another_users_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $otherUser = User::factory()->create();
        $order = Order::factory()->for($otherUser)->create([
            'status' => OrderStatus::Confirmed,
        ]);

        $this->actingAsApiUser($user)
            ->postJson("/api/v1/orders/{$order->id}/payments", [
                'payment_method' => PaymentMethod::CreditCard->value,
            ])
            ->assertNotFound();
    }

    public function test_invalid_payment_method_returns_validation_error(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'status' => OrderStatus::Confirmed,
        ]);

        $this->actingAsApiUser($user)
            ->postJson("/api/v1/orders/{$order->id}/payments", [
                'payment_method' => 'bank_transfer',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_method']);
    }

    public function test_authenticated_user_can_list_own_payments(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $otherUser = User::factory()->create();
        $order = Order::factory()->for($user)->create();
        $otherOrder = Order::factory()->for($otherUser)->create();

        Payment::factory()->count(2)->for($order)->create();
        Payment::factory()->count(3)->for($otherOrder)->create();

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/payments');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.payments')
            ->assertJsonPath('data.meta.total', 2);
    }

    public function test_payment_list_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create();

        Payment::factory()->for($order)->create(['status' => PaymentStatus::Successful]);
        Payment::factory()->for($order)->create(['status' => PaymentStatus::Failed]);

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/payments?status=successful');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data.payments')
            ->assertJsonPath('data.payments.0.status', PaymentStatus::Successful->value);
    }

    public function test_payment_list_can_be_filtered_by_payment_method(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create();

        Payment::factory()->for($order)->create(['payment_method' => PaymentMethod::CreditCard]);
        Payment::factory()->for($order)->create(['payment_method' => PaymentMethod::Paypal]);

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/payments?payment_method=paypal');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data.payments')
            ->assertJsonPath('data.payments.0.payment_method', PaymentMethod::Paypal->value);
    }

    public function test_authenticated_user_can_show_own_payment(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'status' => OrderStatus::Confirmed,
            'total' => 99.99,
        ]);
        $payment = Payment::factory()->for($order)->create([
            'payment_method' => PaymentMethod::CreditCard,
            'status' => PaymentStatus::Successful,
        ]);

        $response = $this->actingAsApiUser($user)->getJson("/api/v1/payments/{$payment->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.payment.id', $payment->id)
            ->assertJsonPath('data.payment.order.id', $order->id)
            ->assertJsonPath('data.payment.order.total', '99.99');
    }

    public function test_authenticated_user_cannot_show_another_users_payment(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $otherUser = User::factory()->create();
        $payment = Payment::factory()->for(Order::factory()->for($otherUser))->create();

        $this->actingAsApiUser($user)
            ->getJson("/api/v1/payments/{$payment->id}")
            ->assertNotFound();
    }

    public function test_authenticated_user_can_list_payments_for_own_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create();

        Payment::factory()->count(2)->for($order)->create();

        $response = $this->actingAsApiUser($user)->getJson("/api/v1/orders/{$order->id}/payments");

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.payments')
            ->assertJsonPath('data.meta.total', 2);
    }

    public function test_authenticated_user_cannot_list_payments_for_another_users_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $otherUser = User::factory()->create();
        $order = Order::factory()->for($otherUser)->create();

        $this->actingAsApiUser($user)
            ->getJson("/api/v1/orders/{$order->id}/payments")
            ->assertNotFound();
    }

    private function actingAsApiUser(User $user): self
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        return $this->withHeader('Authorization', 'Bearer '.$response->json('data.access_token'));
    }
}
