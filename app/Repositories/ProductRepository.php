<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductRepository
{
    public function __construct(protected Product $model)
    {
    }

    public function all(): Collection
    {
        return $this->model->with(['category', 'subcategory'])->get();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->with(['category', 'subcategory'])
            ->paginate($perPage);
    }

    public function find(int $id): ?Product
    {
        return $this->model->with(['category', 'subcategory', 'inventory.warehouse'])
            ->find($id);
    }

    public function findBySku(string $sku): ?Product
    {
        return $this->model->where('sku', $sku)->first();
    }

    public function create(array $data): Product
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data): bool
    {
        return $this->model->where('id', $id)->update($data);
    }

    public function delete(int $id): bool
    {
        return $this->model->where('id', $id)->delete();
    }

    public function search(string $query, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%")
              ->orWhere('sku', 'like', "%{$query}%");
        })
        ->with(['category', 'subcategory'])
        ->paginate($perPage);
    }

    public function filter(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->with(['category', 'subcategory']);

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['subcategory_id'])) {
            $query->where('subcategory_id', $filters['subcategory_id']);
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['warehouse_id'])) {
            $query->whereHas('inventory', function ($q) use ($filters) {
                $q->where('warehouse_id', $filters['warehouse_id'])
                  ->where('quantity', '>', 0);
            });
        }

        if (isset($filters['stock_status'])) {
            if ($filters['stock_status'] === 'in_stock') {
                $query->whereHas('inventory', function ($q) {
                    $q->where('quantity', '>', 0);
                });
            } elseif ($filters['stock_status'] === 'out_of_stock') {
                $query->whereDoesntHave('inventory', function ($q) {
                    $q->where('quantity', '>', 0);
                });
            } elseif ($filters['stock_status'] === 'low_stock') {
                $query->whereHas('inventory', function ($q) {
                    $q->whereColumn('quantity', '<=', 'products.reorder_level');
                });
            }
        }

        if (isset($filters['sort_by'])) {
            $direction = $filters['sort_direction'] ?? 'asc';
            $query->orderBy($filters['sort_by'], $direction);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query->paginate($perPage);
    }

    public function getLowStockProducts(): Collection
    {
        return $this->model->whereHas('inventory', function ($q) {
            $q->whereColumn('quantity', '<=', 'products.reorder_level');
        })
        ->with(['category', 'inventory.warehouse'])
        ->get();
    }
}

