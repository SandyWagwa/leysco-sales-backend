<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderRepository
{
    public function __construct(protected Order $model)
    {
    }

    public function all(): Collection
    {
        return $this->model->with(['customer', 'user', 'orderItems.product'])->get();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->with(['customer', 'user', 'orderItems.product'])
            ->paginate($perPage);
    }

    public function find(int $id): ?Order
    {
        return $this->model->with([
            'customer',
            'user',
            'orderItems.product',
            'orderItems.warehouse',
            'stockReservations'
        ])->find($id);
    }

    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return $this->model->where('order_number', $orderNumber)->first();
    }

    public function create(array $data): Order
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

    public function filter(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->with(['customer', 'user', 'orderItems.product']);

        if (isset($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('order_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('order_date', '<=', $filters['date_to']);
        }

        if (isset($filters['sort_by'])) {
            $direction = $filters['sort_direction'] ?? 'desc';
            $query->orderBy($filters['sort_by'], $direction);
        } else {
            $query->orderBy('order_date', 'desc');
        }

        return $query->paginate($perPage);
    }

    public function getCustomerOrders(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->where('customer_id', $customerId)
            ->with(['user', 'orderItems.product'])
            ->orderBy('order_date', 'desc')
            ->paginate($perPage);
    }
}

