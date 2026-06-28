<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'payment_reference' => $this->payment_reference,
            'payment_method' => $this->payment_method?->value,
            'status' => $this->status?->value,
            'gateway_response' => $this->gateway_response,
            'order' => $this->whenLoaded('order', fn (): array => [
                'id' => $this->order->id,
                'total' => $this->order->total,
                'status' => $this->order->status?->value,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
