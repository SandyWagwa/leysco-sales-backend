<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockReservation;
use App\Models\Customer;
use App\Models\Product;
use App\Repositories\OrderRepository;
use App\Repositories\InventoryRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class LeysOrderService
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InventoryRepository $inventoryRepository
    ) {
    }

    public function createOrder(array $data, int $userId): array
    {
        try {
            DB::beginTransaction();

            // Validate customer
            $customer = Customer::findOrFail($data['customer_id']);

            // Validate credit limit
            if (!$customer->hasSufficientCredit($data['total_amount'])) {
                return [
                    'success' => false,
                    'message' => 'Insufficient credit limit',
                    'errors' => [
                        'credit_limit' => [
                            "Available credit: " . formatCurrency($customer->available_credit)
                        ]
                    ]
                ];
            }

            // Validate and reserve stock
            $reservations = [];
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $warehouseId = $item['warehouse_id'];
                $quantity = $item['quantity'];

                // Check availability
                $inventory = $this->inventoryRepository->find($product->id, $warehouseId);
                if (!$inventory || $inventory->available_quantity < $quantity) {
                    DB::rollBack();
                    return [
                        'success' => false,
                        'message' => "Insufficient stock for product: {$product->name}",
                        'errors' => [
                            'stock' => [
                                "Available: {$inventory?->available_quantity ?? 0}, Requested: {$quantity}"
                            ]
                        ]
                    ];
                }

                // Reserve stock
                if (!$this->inventoryRepository->reserveStock($product->id, $warehouseId, $quantity)) {
                    DB::rollBack();
                    return [
                        'success' => false,
                        'message' => "Failed to reserve stock for product: {$product->name}",
                    ];
                }
            }

            // Create order
            $orderData = [
                'order_number' => generateOrderNumber(),
                'customer_id' => $data['customer_id'],
                'user_id' => $userId,
                'status' => Order::STATUS_PENDING,
                'subtotal' => $data['subtotal'],
                'discount_amount' => $data['discount_amount'] ?? 0,
                'discount_type' => $data['discount_type'] ?? null,
                'tax_amount' => $data['tax_amount'],
                'total_amount' => $data['total_amount'],
                'notes' => $data['notes'] ?? null,
                'order_date' => now(),
            ];

            $order = $this->orderRepository->create($orderData);

            // Create order items and stock reservations
            foreach ($data['items'] as $item) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $item['warehouse_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'discount_type' => $item['discount_type'] ?? null,
                    'tax_rate' => $item['tax_rate'],
                    'tax_amount' => $item['tax_amount'],
                    'line_total' => $item['line_total'],
                ]);

                // Create stock reservation
                StockReservation::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $item['warehouse_id'],
                    'quantity' => $item['quantity'],
                    'expires_at' => now()->addMinutes(30),
                ]);
            }

            // Update customer balance
            $customer->increment('current_balance', $order->total_amount);

            DB::commit();

            // Clear cache (dashboard data depends on orders)
            Cache::flush();

            return [
                'success' => true,
                'message' => 'Order created successfully',
                'data' => $order->load(['customer', 'user', 'orderItems.product']),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Failed to create order: ' . $e->getMessage(),
            ];
        }
    }

    public function calculateOrderTotal(array $items, float $orderDiscount = 0, string $orderDiscountType = null): array
    {
        $subtotal = 0;
        $totalTax = 0;
        $calculatedItems = [];

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $quantity = $item['quantity'];
            $unitPrice = $item['unit_price'] ?? $product->price;

            // Line discount
            $lineDiscount = $item['discount_amount'] ?? 0;
            $lineDiscountType = $item['discount_type'] ?? null;

            if ($lineDiscountType === 'percentage') {
                $lineDiscountAmount = ($unitPrice * $quantity) * ($lineDiscount / 100);
            } else {
                $lineDiscountAmount = $lineDiscount;
            }

            $lineSubtotal = ($unitPrice * $quantity) - $lineDiscountAmount;
            $taxRate = $item['tax_rate'] ?? $product->tax_rate;
            $lineTax = calculateTax($lineSubtotal, $taxRate);
            $lineTotal = $lineSubtotal + $lineTax;

            $subtotal += $lineSubtotal;
            $totalTax += $lineTax;

            $calculatedItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => $lineDiscountAmount,
                'discount_type' => $lineDiscountType,
                'tax_rate' => $taxRate,
                'tax_amount' => $lineTax,
                'line_total' => $lineTotal,
            ];
        }

        // Apply order-level discount
        if ($orderDiscount > 0) {
            if ($orderDiscountType === 'percentage') {
                $orderDiscountAmount = $subtotal * ($orderDiscount / 100);
            } else {
                $orderDiscountAmount = $orderDiscount;
            }
            $subtotal -= $orderDiscountAmount;
        } else {
            $orderDiscountAmount = 0;
        }

        // Recalculate tax on discounted subtotal
        $totalTax = calculateTax($subtotal, 16); // Default tax rate

        $totalAmount = $subtotal + $totalTax;

        return [
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($orderDiscountAmount, 2),
            'discount_type' => $orderDiscountType,
            'tax_amount' => round($totalTax, 2),
            'total_amount' => round($totalAmount, 2),
            'items' => $calculatedItems,
        ];
    }

    public function updateOrderStatus(int $orderId, string $status): array
    {
        $order = $this->orderRepository->find($orderId);

        if (!$order) {
            return [
                'success' => false,
                'message' => 'Order not found',
            ];
        }

        // Validate status transition
        if ($status === Order::STATUS_CANCELLED && !$order->canBeCancelled()) {
            return [
                'success' => false,
                'message' => 'Order cannot be cancelled at this stage',
            ];
        }

        $order->update(['status' => $status]);

        // If cancelled, release reserved stock
        if ($status === Order::STATUS_CANCELLED) {
            foreach ($order->stockReservations as $reservation) {
                $this->inventoryRepository->releaseStock(
                    $reservation->product_id,
                    $reservation->warehouse_id,
                    $reservation->quantity
                );
            }
            $order->stockReservations()->delete();
        }

        // Clear cache (dashboard data depends on orders)
        Cache::flush();

        return [
            'success' => true,
            'message' => 'Order status updated successfully',
            'data' => $order->load(['customer', 'user', 'orderItems.product']),
        ];
    }

    public function releaseExpiredReservations(): void
    {
        $expiredReservations = StockReservation::where('expires_at', '<', now())
            ->whereNull('order_id')
            ->get();

        foreach ($expiredReservations as $reservation) {
            $this->inventoryRepository->releaseStock(
                $reservation->product_id,
                $reservation->warehouse_id,
                $reservation->quantity
            );
            $reservation->delete();
        }
    }
}

