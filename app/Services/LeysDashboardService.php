<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Inventory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeysDashboardService
{
    public function getSummary(array $filters = []): array
    {
        $cacheKey = 'dashboard_summary_' . md5(json_encode($filters));
        
        return Cache::remember($cacheKey, 300, function () use ($filters) {
            $dateRange = $this->getDateRange($filters['period'] ?? 'today');

            $orders = Order::whereBetween('order_date', $dateRange)
                ->where('status', '!=', Order::STATUS_CANCELLED);

            $totalSales = $orders->sum('total_amount');
            $orderCount = $orders->count();
            $averageOrderValue = $orderCount > 0 ? $totalSales / $orderCount : 0;

            // Inventory turnover rate (simplified calculation)
            $inventoryValue = Inventory::sum(DB::raw('quantity * (SELECT price FROM products WHERE products.id = inventory.product_id)'));
            $inventoryTurnover = $inventoryValue > 0 ? ($totalSales / $inventoryValue) : 0;

            return [
                'total_sales' => round($totalSales, 2),
                'total_sales_formatted' => formatCurrency($totalSales),
                'order_count' => $orderCount,
                'average_order_value' => round($averageOrderValue, 2),
                'average_order_value_formatted' => formatCurrency($averageOrderValue),
                'inventory_turnover_rate' => round($inventoryTurnover, 2),
                'period' => $filters['period'] ?? 'today',
                'date_from' => $dateRange[0],
                'date_to' => $dateRange[1],
            ];
        });
    }

    public function getSalesPerformance(array $filters = []): array
    {
        $cacheKey = 'dashboard_sales_performance_' . md5(json_encode($filters));
        
        return Cache::remember($cacheKey, 300, function () use ($filters) {
            $dateRange = $this->getDateRange($filters['period'] ?? 'today');

            $orders = Order::whereBetween('order_date', $dateRange)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->select(
                    DB::raw('DATE(order_date) as date'),
                    DB::raw('SUM(total_amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            return [
                'data' => $orders,
                'period' => $filters['period'] ?? 'today',
                'date_from' => $dateRange[0],
                'date_to' => $dateRange[1],
            ];
        });
    }

    public function getInventoryStatus(): array
    {
        $cacheKey = 'dashboard_inventory_status';
        
        return Cache::remember($cacheKey, 600, function () {
            $inventory = Inventory::with(['product.category'])
                ->select(
                    'product_id',
                    DB::raw('SUM(quantity) as total_quantity'),
                    DB::raw('SUM(reserved_quantity) as total_reserved')
                )
                ->groupBy('product_id')
                ->get();

            $categorySummary = [];
            
            foreach ($inventory as $item) {
                $categoryName = $item->product->category->name ?? 'Uncategorized';
                
                if (!isset($categorySummary[$categoryName])) {
                    $categorySummary[$categoryName] = [
                        'category' => $categoryName,
                        'total_quantity' => 0,
                        'total_reserved' => 0,
                        'available' => 0,
                        'product_count' => 0,
                    ];
                }

                $categorySummary[$categoryName]['total_quantity'] += $item->total_quantity;
                $categorySummary[$categoryName]['total_reserved'] += $item->total_reserved;
                $categorySummary[$categoryName]['available'] += ($item->total_quantity - $item->total_reserved);
                $categorySummary[$categoryName]['product_count']++;
            }

            return [
                'categories' => array_values($categorySummary),
            ];
        });
    }

    public function getTopProducts(int $limit = 5): array
    {
        $cacheKey = "dashboard_top_products_{$limit}";
        
        return Cache::remember($cacheKey, 600, function () use ($limit) {
            $topProducts = DB::table('order_items')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->where('orders.status', '!=', Order::STATUS_CANCELLED)
                ->select(
                    'products.id',
                    'products.name',
                    'products.sku',
                    DB::raw('SUM(order_items.quantity) as total_quantity'),
                    DB::raw('SUM(order_items.line_total) as total_revenue')
                )
                ->groupBy('products.id', 'products.name', 'products.sku')
                ->orderBy('total_quantity', 'desc')
                ->limit($limit)
                ->get();

            return [
                'products' => $topProducts,
            ];
        });
    }

    private function getDateRange(string $period): array
    {
        return match($period) {
            'today' => [Carbon::today(), Carbon::today()->endOfDay()],
            'week' => [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()],
            'month' => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
            'quarter' => [Carbon::now()->startOfQuarter(), Carbon::now()->endOfQuarter()],
            'year' => [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()],
            default => [Carbon::today(), Carbon::today()->endOfDay()],
        };
    }
}

