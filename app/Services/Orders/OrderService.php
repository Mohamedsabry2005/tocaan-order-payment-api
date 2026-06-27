<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function create(User $user, array $validatedData): Order
    {
        return DB::transaction(function () use ($user, $validatedData) {
            $order = $user->orders()->create([
                'customer_name' => $validatedData['customer_name'],
                'customer_email' => $validatedData['customer_email'],
                'status' => $validatedData['status'] ?? OrderStatus::Pending,
                'total' => 0,
            ]);

            $total = $this->replaceOrderItems($order, $validatedData['items']);

            $order->update([
                'total' => $total,
            ]);

            return $this->loadOrderRelations($order);
        });
    }

    public function update(Order $order, array $validatedData): Order
    {
        return DB::transaction(function () use ($order, $validatedData) {
            $orderData = array_filter(
                [
                    'customer_name' => $validatedData['customer_name'] ?? null,
                    'customer_email' => $validatedData['customer_email'] ?? null,
                    'status' => $validatedData['status'] ?? null,
                ],
                fn (mixed $value): bool => $value !== null
            );

            if ($orderData !== []) {
                $order->update($orderData);
            }

            if (array_key_exists('items', $validatedData)) {
                $total = $this->replaceOrderItems($order, $validatedData['items']);

                $order->update([
                    'total' => $total,
                ]);
            }

            return $this->loadOrderRelations($order);
        });
    }

    public function delete(Order $order): bool
    {
        if ($order->payments()->exists()) {
            return false;
        }

        $order->delete();

        return true;
    }

    private function replaceOrderItems(Order $order, array $items): string
    {
        $order->orderItems()->delete();

        $total = 0.0;

        foreach ($items as $item) {
            $subtotal = $this->roundMoney($item['quantity'] * $item['price']);
            $total += $subtotal;

            $order->orderItems()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'price' => $this->roundMoney($item['price']),
                'subtotal' => $subtotal,
            ]);
        }

        return $this->formatMoney($total);
    }

    private function loadOrderRelations(Order $order): Order
    {
        return $order->load(['orderItems'])->loadCount('payments');
    }

    private function roundMoney(float|int|string $amount): float
    {
        return round((float) $amount, 2);
    }

    private function formatMoney(float $amount): string
    {
        return number_format($this->roundMoney($amount), 2, '.', '');
    }
}
