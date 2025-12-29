<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Repositories\OrderRepository;
use App\Services\LeysOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected LeysOrderService $orderService
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware('credit.check')->only(['store']);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only(['customer_id', 'user_id', 'status', 'date_from', 'date_to', 'sort_by', 'sort_direction']);

        // Sales Representatives can only see their own orders
        if ($request->user()->isSalesRepresentative()) {
            $filters['user_id'] = $request->user()->id;
        }

        $orders = $this->orderRepository->filter($filters, $perPage);

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully',
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        // Sales Representatives can only see their own orders
        if (request()->user()->isSalesRepresentative() && $order->user_id !== request()->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order retrieved successfully',
            'data' => new OrderResource($order),
        ], 200);
    }

    public function store(OrderRequest $request): JsonResponse
    {
        // Calculate order totals
        $calculation = $this->orderService->calculateOrderTotal(
            $request->input('items'),
            $request->input('discount_amount', 0),
            $request->input('discount_type')
        );

        // Merge calculated values into request data
        $orderData = array_merge($request->validated(), [
            'subtotal' => $calculation['subtotal'],
            'discount_amount' => $calculation['discount_amount'],
            'discount_type' => $calculation['discount_type'],
            'tax_amount' => $calculation['tax_amount'],
            'total_amount' => $calculation['total_amount'],
        ]);

        $result = $this->orderService->createOrder($orderData, $request->user()->id);

        if (!$result['success']) {
            return response()->json($result, 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => new OrderResource($result['data']),
        ], 201);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id): JsonResponse
    {
        $result = $this->orderService->updateOrderStatus($id, $request->input('status'));

        if (!$result['success']) {
            return response()->json($result, 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => new OrderResource($result['data']),
        ], 200);
    }

    public function invoice(int $id): JsonResponse
    {
        $order = $this->orderRepository->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice data retrieved successfully',
            'data' => [
                'invoice_number' => $order->order_number,
                'order' => new OrderResource($order),
                'invoice_date' => $order->order_date,
                'due_date' => $order->order_date->addDays($order->customer->payment_terms),
            ],
        ], 200);
    }

    public function calculateTotal(Request $request): JsonResponse
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_type' => ['nullable', 'in:percentage,fixed'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'in:percentage,fixed'],
        ]);

        $calculation = $this->orderService->calculateOrderTotal(
            $request->input('items'),
            $request->input('discount_amount', 0),
            $request->input('discount_type')
        );

        return response()->json([
            'success' => true,
            'message' => 'Order total calculated successfully',
            'data' => $calculation,
        ], 200);
    }
}

