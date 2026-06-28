<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayFactory $paymentGatewayFactory,
    ) {
    }

    public function process(Order $order, array $validatedData): Payment
    {
        if ($order->status !== OrderStatus::Confirmed) {
            throw new InvalidArgumentException('Order is not confirmed.');
        }

        return DB::transaction(function () use ($order, $validatedData) {
            $paymentMethod = PaymentMethod::from($validatedData['payment_method']);
            $gateway = $this->paymentGatewayFactory->make($paymentMethod);
            $result = $gateway->process($order);

            $payment = $order->payments()->create([
                'payment_reference' => $result->transactionId,
                'payment_method' => $paymentMethod,
                'status' => $result->status,
                'gateway_response' => $result->gatewayResponse,
            ]);

            return $payment->load('order');
        });
    }
}
