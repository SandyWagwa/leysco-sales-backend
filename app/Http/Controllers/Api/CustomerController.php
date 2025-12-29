<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\OrderResource;
use App\Repositories\CustomerRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(protected CustomerRepository $customerRepository)
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');

        if ($search) {
            $customers = $this->customerRepository->search($search, $perPage);
        } else {
            $customers = $this->customerRepository->paginate($perPage);
        }

        return response()->json([
            'success' => true,
            'message' => 'Customers retrieved successfully',
            'data' => CustomerResource::collection($customers->items()),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
                'last_page' => $customers->lastPage(),
            ],
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $customer = $this->customerRepository->find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Customer retrieved successfully',
            'data' => new CustomerResource($customer),
        ], 200);
    }

    public function store(CustomerRequest $request): JsonResponse
    {
        $customer = $this->customerRepository->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => new CustomerResource($customer),
        ], 201);
    }

    public function update(CustomerRequest $request, int $id): JsonResponse
    {
        $customer = $this->customerRepository->find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        $this->customerRepository->update($id, $request->validated());
        $customer->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => new CustomerResource($customer),
        ], 200);
    }

    public function destroy(int $id): JsonResponse
    {
        $customer = $this->customerRepository->find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        $this->customerRepository->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully',
        ], 200);
    }

    public function orders(int $id, Request $request): JsonResponse
    {
        $customer = $this->customerRepository->find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        $perPage = $request->input('per_page', 15);
        $orders = $this->customerRepository->getCustomerOrders($id, $perPage);

        return response()->json([
            'success' => true,
            'message' => 'Customer orders retrieved successfully',
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ], 200);
    }

    public function creditStatus(int $id): JsonResponse
    {
        $customer = $this->customerRepository->find($id);

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Credit status retrieved successfully',
            'data' => [
                'credit_limit' => $customer->credit_limit,
                'credit_limit_formatted' => formatCurrency($customer->credit_limit),
                'current_balance' => $customer->current_balance,
                'current_balance_formatted' => formatCurrency($customer->current_balance),
                'available_credit' => $customer->available_credit,
                'available_credit_formatted' => formatCurrency($customer->available_credit),
                'credit_utilization' => $customer->credit_limit > 0 
                    ? round(($customer->current_balance / $customer->credit_limit) * 100, 2)
                    : 0,
            ],
        ], 200);
    }

    public function mapData(): JsonResponse
    {
        $customers = $this->customerRepository->getMapData();

        return response()->json([
            'success' => true,
            'message' => 'Customer map data retrieved successfully',
            'data' => $customers,
        ], 200);
    }
}
