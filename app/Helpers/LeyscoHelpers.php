<?php

if (!function_exists('formatCurrency')) {
    /**
     * Format amount as Kenyan Shilling currency
     * 
     * @param float $amount
     * @return string
     */
    function formatCurrency($amount): string
    {
        return 'KES ' . number_format($amount, 2, '.', ',') . ' /=';
    }
}

if (!function_exists('generateOrderNumber')) {
    /**
     * Generate unique order number in format: ORD-YYYY-MM-XXX
     * 
     * @return string
     */
    function generateOrderNumber(): string
    {
        $year = date('Y');
        $month = date('m');
        
        // Get the last order number for this month
        $lastOrder = \App\Models\Order::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();
        
        if ($lastOrder && preg_match('/ORD-\d{4}-\d{2}-(\d+)/', $lastOrder->order_number, $matches)) {
            $sequence = (int) $matches[1] + 1;
        } else {
            $sequence = 1;
        }
        
        return sprintf('ORD-%s-%s-%03d', $year, $month, $sequence);
    }
}

if (!function_exists('calculateTax')) {
    /**
     * Calculate tax amount from base amount and tax rate
     * 
     * @param float $amount
     * @param float $rate Tax rate as percentage (e.g., 16.0 for 16%)
     * @return float
     */
    function calculateTax($amount, $rate): float
    {
        return round($amount * ($rate / 100), 2);
    }
}

