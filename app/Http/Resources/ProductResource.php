<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->whenLoaded('category', function () {
                return [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ];
            }),
            'subcategory' => $this->whenLoaded('subcategory', function () {
                return [
                    'id' => $this->subcategory->id,
                    'name' => $this->subcategory->name,
                ];
            }),
            'description' => $this->description,
            'price' => $this->price,
            'price_formatted' => formatCurrency($this->price),
            'tax_rate' => $this->tax_rate,
            'unit' => $this->unit,
            'packaging' => $this->packaging,
            'min_order_quantity' => $this->min_order_quantity,
            'reorder_level' => $this->reorder_level,
            'total_stock' => $this->when(isset($this->total_stock), $this->total_stock),
            'inventory' => InventoryResource::collection($this->whenLoaded('inventory')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

