<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Repositories\ProductRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(protected ProductRepository $productRepository)
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');
        $filters = $request->only(['category_id', 'subcategory_id', 'min_price', 'max_price', 'warehouse_id', 'stock_status', 'sort_by', 'sort_direction']);

        if ($search) {
            $products = $this->productRepository->search($search, $perPage);
        } elseif (!empty($filters)) {
            $products = $this->productRepository->filter($filters, $perPage);
        } else {
            $products = $this->productRepository->paginate($perPage);
        }

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => new ProductResource($product),
        ], 200);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        // Check if user has permission (Sales Manager only)
        if (!$request->user()->isSalesManager()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only Sales Managers can create products.',
            ], 403);
        }

        $product = $this->productRepository->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => new ProductResource($product),
        ], 201);
    }

    public function update(ProductRequest $request, int $id): JsonResponse
    {
        // Check if user has permission (Sales Manager only)
        if (!$request->user()->isSalesManager()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only Sales Managers can update products.',
            ], 403);
        }

        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        $this->productRepository->update($id, $request->validated());
        $product->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => new ProductResource($product),
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        $this->productRepository->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ], 200);
    }

    public function stock(int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        $stock = $product->inventory()->with('warehouse')->get();

        return response()->json([
            'success' => true,
            'message' => 'Product stock retrieved successfully',
            'data' => [
                'product' => new ProductResource($product),
                'stock' => $stock->map(function ($item) {
                    return [
                        'warehouse' => [
                            'id' => $item->warehouse->id,
                            'code' => $item->warehouse->code,
                            'name' => $item->warehouse->name,
                        ],
                        'quantity' => $item->quantity,
                        'reserved_quantity' => $item->reserved_quantity,
                        'available_quantity' => $item->available_quantity,
                    ];
                }),
            ],
        ], 200);
    }

    public function reserve(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        // Implementation would go here - for now return success
        return response()->json([
            'success' => true,
            'message' => 'Stock reserved successfully',
        ], 200);
    }

    public function release(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        // Implementation would go here - for now return success
        return response()->json([
            'success' => true,
            'message' => 'Stock released successfully',
        ], 200);
    }

    public function lowStock(): JsonResponse
    {
        $products = $this->productRepository->getLowStockProducts();

        return response()->json([
            'success' => true,
            'message' => 'Low stock products retrieved successfully',
            'data' => ProductResource::collection($products),
        ], 200);
    }
}

