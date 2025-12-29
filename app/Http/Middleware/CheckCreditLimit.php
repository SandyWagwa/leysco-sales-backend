<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Customer;

class CheckCreditLimit
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply to order creation
        if ($request->isMethod('POST') && $request->routeIs('orders.store')) {
            $customerId = $request->input('customer_id');
            $totalAmount = $request->input('total_amount', 0);

            if ($customerId) {
                $customer = Customer::find($customerId);

                if (!$customer) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Customer not found',
                        'errors' => ['customer_id' => ['The selected customer does not exist.']]
                    ], 404);
                }

                if (!$customer->hasSufficientCredit($totalAmount)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient credit limit',
                        'errors' => [
                            'credit_limit' => [
                                "Customer credit limit exceeded. Available credit: " . formatCurrency($customer->available_credit)
                            ]
                        ]
                    ], 422);
                }
            }
        }

        return $next($request);
    }
}

