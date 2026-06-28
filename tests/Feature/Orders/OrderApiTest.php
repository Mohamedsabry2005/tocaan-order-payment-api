<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_order_with_items(): void
    {
        $response = $this->postOrder([
            'customer_name' => 'Sabry Ahmed',
            'customer_email' => 'sabry@example.com',
            'status' => OrderStatus::Pending->value,
            'items' => [
                [
                    'product_name' => 'Product One',
                    'quantity' => 2,
                    'price' => 15.50,
                ],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.order.customer_name', 'Sabry Ahmed')
            ->assertJsonPath('data.order.customer_email', 'sabry@example.com')
            ->assertJsonPath('data.order.status', OrderStatus::Pending->value)
            ->assertJsonPath('data.order.items.0.product_name', 'Product One');

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Sabry Ahmed',
            'customer_email' => 'sabry@example.com',
            'status' => OrderStatus::Pending->value,
            'total' => 31.00,
        ]);
    }

    public function test_item_subtotals_are_rounded_and_order_total_is_calculated_correctly(): void
    {
        $response = $this->postOrder([
            'customer_name' => 'Rounded User',
            'customer_email' => 'rounded@example.com',
            'items' => [
                [
                    'product_name' => 'Rounded A',
                    'quantity' => 3,
                    'price' => 10.555,
                ],
                [
                    'product_name' => 'Rounded B',
                    'quantity' => 1,
                    'price' => 2.335,
                ],
            ],
        ]);

        $orderId = $response->json('data.order.id');

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_name' => 'Rounded A',
            'subtotal' => 31.67,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_name' => 'Rounded B',
            'subtotal' => 2.34,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'total' => 34.01,
        ]);
    }

    public function test_client_sent_total_is_ignored(): void
    {
        $response = $this->postOrder([
            'customer_name' => 'Ignored Total',
            'customer_email' => 'ignore@example.com',
            'total' => 99999,
            'items' => [
                [
                    'product_name' => 'Product One',
                    'quantity' => 2,
                    'price' => 10,
                ],
            ],
        ]);

        $orderId = $response->json('data.order.id');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'total' => 20.00,
        ]);
    }

    public function test_unauthenticated_user_cannot_create_order(): void
    {
        $this->postJson('/api/v1/orders', [
            'customer_name' => 'Guest User',
            'customer_email' => 'guest@example.com',
            'items' => [
                [
                    'product_name' => 'Product One',
                    'quantity' => 1,
                    'price' => 25,
                ],
            ],
        ])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertExactJson([
                'message' => 'Unauthenticated.',
                'errors' => [],
            ]);
    }

    public function test_authenticated_user_can_list_only_own_orders(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $otherUser = User::factory()->create();

        Order::factory()->count(2)->for($user)->create();
        Order::factory()->count(3)->for($otherUser)->create();

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/orders');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.orders')
            ->assertJsonPath('data.meta.total', 2);
    }

    public function test_orders_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        Order::factory()->for($user)->create(['status' => OrderStatus::Pending]);
        Order::factory()->for($user)->create(['status' => OrderStatus::Confirmed]);

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/orders?status=confirmed');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data.orders')
            ->assertJsonPath('data.orders.0.status', OrderStatus::Confirmed->value);
    }

    public function test_authenticated_user_can_show_own_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create();
        OrderItem::factory()->for($order)->create();

        $response = $this->actingAsApiUser($user)->getJson("/api/v1/orders/{$order->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.order.id', $order->id)
            ->assertJsonPath('data.order.customer_email', $order->customer_email);
    }

    public function test_authenticated_user_cannot_show_another_users_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $otherUser = User::factory()->create();
        $order = Order::factory()->for($otherUser)->create();

        $this->actingAsApiUser($user)
            ->getJson("/api/v1/orders/{$order->id}")
            ->assertNotFound();
    }

    public function test_authenticated_user_can_update_order_customer_details_and_status(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create([
            'customer_name' => 'Old Name',
            'customer_email' => 'old@example.com',
            'status' => OrderStatus::Pending,
        ]);
        OrderItem::factory()->for($order)->create([
            'quantity' => 2,
            'price' => 10,
            'subtotal' => 20,
        ]);
        $order->update(['total' => 20]);

        $response = $this->actingAsApiUser($user)->putJson("/api/v1/orders/{$order->id}", [
            'customer_name' => 'New Name',
            'customer_email' => 'new@example.com',
            'status' => OrderStatus::Confirmed->value,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.order.customer_name', 'New Name')
            ->assertJsonPath('data.order.customer_email', 'new@example.com')
            ->assertJsonPath('data.order.status', OrderStatus::Confirmed->value)
            ->assertJsonPath('data.order.total', '20.00');
    }

    public function test_authenticated_user_can_replace_order_items_and_total_is_recalculated(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create(['total' => 20]);
        OrderItem::factory()->count(2)->for($order)->create();

        $response = $this->actingAsApiUser($user)->putJson("/api/v1/orders/{$order->id}", [
            'items' => [
                [
                    'product_name' => 'Replacement Product',
                    'quantity' => 3,
                    'price' => 7.25,
                ],
            ],
        ]);

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data.order.items')
            ->assertJsonPath('data.order.items.0.product_name', 'Replacement Product')
            ->assertJsonPath('data.order.total', '21.75');

        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total' => 21.75,
        ]);
    }

    public function test_authenticated_user_can_update_without_items_and_existing_items_and_total_remain_unchanged(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create(['total' => 44.44]);
        OrderItem::factory()->count(2)->for($order)->create();

        $response = $this->actingAsApiUser($user)->putJson("/api/v1/orders/{$order->id}", [
            'customer_name' => 'Still Same Items',
        ]);

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.order.items')
            ->assertJsonPath('data.order.total', '44.44')
            ->assertJsonPath('data.order.customer_name', 'Still Same Items');
    }

    public function test_authenticated_user_can_delete_order_with_no_payments(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create();

        $this->actingAsApiUser($user)
            ->deleteJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertContent('{"message":"Order deleted successfully.","data":{}}');

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    public function test_authenticated_user_cannot_delete_order_that_has_payments(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $order = Order::factory()->for($user)->create();
        Payment::factory()->for($order)->create([
            'payment_method' => PaymentMethod::CreditCard,
            'status' => PaymentStatus::Pending,
        ]);

        $this->actingAsApiUser($user)
            ->deleteJson("/api/v1/orders/{$order->id}")
            ->assertStatus(Response::HTTP_CONFLICT)
            ->assertContent('{"message":"Order cannot be deleted because it has associated payments.","errors":{}}');
    }

    private function postOrder(array $payload)
    {
        $user = User::factory()->create(['password' => 'password123']);

        return $this->actingAsApiUser($user)->postJson('/api/v1/orders', $payload);
    }

    private function actingAsApiUser(User $user): self
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }
}
