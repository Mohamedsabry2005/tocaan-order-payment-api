<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_reference' => strtoupper(fake()->unique()->bothify('PAY-####-????')),
            'payment_method' => PaymentMethod::CreditCard,
            'status' => PaymentStatus::Pending,
            'gateway_response' => null,
        ];
    }
}
