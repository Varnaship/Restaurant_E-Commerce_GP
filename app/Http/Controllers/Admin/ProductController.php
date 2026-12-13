<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\StoredProcedureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function __construct(public StoredProcedureService $storedProcedures) {}

    /**
     * List all products including inactive/archived for admin/manager review.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('create', Product::class);

        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));

        $products = Product::query()
            ->with(['categories', 'allergens', 'promoCode'])
            ->orderByDesc('ProductID')
            ->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Create a new product via sp_upsert_product.
     */
    public function store(UpsertProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $productId = $this->storedProcedures->upsertProduct($request->validated());
        $product = Product::with(['categories', 'allergens', 'promoCode'])->findOrFail($productId);

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    /**
     * Show any product for admin/manager inspection.
     */
    public function show(Product $product): ProductResource
    {
        Gate::authorize('view', $product);

        return new ProductResource($product->load(['categories', 'allergens', 'promoCode']));
    }

    /**
     * Update an existing product via sp_upsert_product.
     */
    public function update(UpsertProductRequest $request, Product $product): ProductResource
    {
        Gate::authorize('update', $product);

        $payload = $request->validated();
        $payload['product_id'] = $product->ProductID;

        $this->storedProcedures->upsertProduct($payload);

        return new ProductResource($product->fresh(['categories', 'allergens', 'promoCode']));
    }

    /**
     * Archive a product without breaking historical order foreign keys.
     */
    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);

        $product->update([
            'is_active' => false,
            'is_archived' => true,
        ]);

        return response()->json([
            'message' => 'Product archived successfully.',
            'product_id' => $product->ProductID,
        ]);
    }
}
