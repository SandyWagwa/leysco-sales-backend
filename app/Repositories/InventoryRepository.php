<?php

namespace App\Repositories;

use App\Models\Inventory;
use Illuminate\Database\Eloquent\Collection;

class InventoryRepository
{
    public function __construct(protected Inventory $model)
    {
    }

    public function getProductStock(int $productId): Collection
    {
        return $this->model->where('product_id', $productId)
            ->with('warehouse')
            ->get();
    }

    public function getWarehouseInventory(int $warehouseId): Collection
    {
        return $this->model->where('warehouse_id', $warehouseId)
            ->with('product.category')
            ->get();
    }

    public function find(int $productId, int $warehouseId): ?Inventory
    {
        return $this->model->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();
    }

    public function createOrUpdate(int $productId, int $warehouseId, int $quantity): Inventory
    {
        return $this->model->updateOrCreate(
            [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
            ],
            [
                'quantity' => $quantity,
            ]
        );
    }

    public function reserveStock(int $productId, int $warehouseId, int $quantity): bool
    {
        $inventory = $this->find($productId, $warehouseId);
        
        if (!$inventory || $inventory->available_quantity < $quantity) {
            return false;
        }

        $inventory->increment('reserved_quantity', $quantity);
        return true;
    }

    public function releaseStock(int $productId, int $warehouseId, int $quantity): bool
    {
        $inventory = $this->find($productId, $warehouseId);
        
        if (!$inventory) {
            return false;
        }

        $inventory->decrement('reserved_quantity', min($quantity, $inventory->reserved_quantity));
        return true;
    }
}

