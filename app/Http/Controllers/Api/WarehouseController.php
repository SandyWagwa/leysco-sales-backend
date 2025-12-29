<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockTransferRequest;
use App\Http\Resources\WarehouseResource;
use App\Models\Warehouse;
use App\Models\StockTransfer;
use App\Repositories\InventoryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct(protected InventoryRepository $inventoryRepository)
    {
        $this->middleware('auth:sanctum');
    }

    public function index(): JsonResponse
    {
        $warehouses = Warehouse::all();

        return response()->json([
            'success' => true,
            'message' => 'Warehouses retrieved successfully',
            'data' => WarehouseResource::collection($warehouses),
        ], 200);
    }

    public function inventory(int $id): JsonResponse
    {
        $warehouse = Warehouse::find($id);

        if (!$warehouse) {
            return response()->json([
                'success' => false,
                'message' => 'Warehouse not found',
            ], 404);
        }

        $inventory = $this->inventoryRepository->getWarehouseInventory($id);

        return response()->json([
            'success' => true,
            'message' => 'Warehouse inventory retrieved successfully',
            'data' => [
                'warehouse' => new WarehouseResource($warehouse),
                'inventory' => $inventory->map(function ($item) {
                    return [
                        'product' => [
                            'id' => $item->product->id,
                            'sku' => $item->product->sku,
                            'name' => $item->product->name,
                        ],
                        'quantity' => $item->quantity,
                        'reserved_quantity' => $item->reserved_quantity,
                        'available_quantity' => $item->available_quantity,
                    ];
                }),
            ],
        ], 200);
    }

    public function transferStock(StockTransferRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Check if source warehouse has sufficient stock
        $inventory = $this->inventoryRepository->find(
            $validated['product_id'],
            $validated['from_warehouse_id']
        );

        if (!$inventory || $inventory->available_quantity < $validated['quantity']) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock in source warehouse',
                'errors' => [
                    'quantity' => [
                        "Available: {$inventory?->available_quantity ?? 0}, Requested: {$validated['quantity']}"
                    ]
                ]
            ], 422);
        }

        // Create transfer record
        $transfer = StockTransfer::create([
            'product_id' => $validated['product_id'],
            'from_warehouse_id' => $validated['from_warehouse_id'],
            'to_warehouse_id' => $validated['to_warehouse_id'],
            'quantity' => $validated['quantity'],
            'status' => StockTransfer::STATUS_PENDING,
            'notes' => $validated['notes'] ?? null,
            'transferred_by' => $request->user()->id,
        ]);

        // Update inventory (in real scenario, this would be done after physical transfer)
        $this->inventoryRepository->createOrUpdate(
            $validated['product_id'],
            $validated['from_warehouse_id'],
            $inventory->quantity - $validated['quantity']
        );

        $this->inventoryRepository->createOrUpdate(
            $validated['product_id'],
            $validated['to_warehouse_id'],
            ($this->inventoryRepository->find($validated['product_id'], $validated['to_warehouse_id'])?->quantity ?? 0) + $validated['quantity']
        );

        return response()->json([
            'success' => true,
            'message' => 'Stock transfer initiated successfully',
            'data' => $transfer,
        ], 201);
    }

    public function transferHistory(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only(['from_warehouse_id', 'to_warehouse_id', 'status']);

        $query = StockTransfer::with(['product', 'fromWarehouse', 'toWarehouse', 'transferredBy']);

        if (isset($filters['from_warehouse_id'])) {
            $query->where('from_warehouse_id', $filters['from_warehouse_id']);
        }

        if (isset($filters['to_warehouse_id'])) {
            $query->where('to_warehouse_id', $filters['to_warehouse_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $transfers = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Stock transfer history retrieved successfully',
            'data' => $transfers->items(),
            'meta' => [
                'current_page' => $transfers->currentPage(),
                'per_page' => $transfers->perPage(),
                'total' => $transfers->total(),
                'last_page' => $transfers->lastPage(),
            ],
        ], 200);
    }
}

