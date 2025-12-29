<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'user' => new UserResource($this->whenLoaded('user')),
            'status' => $this->status,
            'subtotal' => $this->subtotal,
            'subtotal_formatted' => formatCurrency($this->subtotal),
            'discount_amount' => $this->discount_amount,
            'discount_type' => $this->discount_type,
            'tax_amount' => $this->tax_amount,
            'tax_amount_formatted' => formatCurrency($this->tax_amount),
            'total_amount' => $this->total_amount,
            'total_amount_formatted' => formatCurrency($this->total_amount),
            'notes' => $this->notes,
            'order_date' => $this->order_date,
            'order_items' => OrderItemResource::collection($this->whenLoaded('orderItems')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

