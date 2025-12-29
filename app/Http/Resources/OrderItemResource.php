<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product' => new ProductResource($this->whenLoaded('product')),
            'warehouse' => new WarehouseResource($this->whenLoaded('warehouse')),
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'unit_price_formatted' => formatCurrency($this->unit_price),
            'discount_amount' => $this->discount_amount,
            'discount_type' => $this->discount_type,
            'tax_rate' => $this->tax_rate,
            'tax_amount' => $this->tax_amount,
            'tax_amount_formatted' => formatCurrency($this->tax_amount),
            'line_total' => $this->line_total,
            'line_total_formatted' => formatCurrency($this->line_total),
        ];
    }
}

