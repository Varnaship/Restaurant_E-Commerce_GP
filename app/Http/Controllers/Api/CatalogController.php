<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CatalogController extends Controller
{
    /**
     * List active, non-archived catalog products with search, filters, and pagination.
     */
    public function products(Request $request): AnonymousResourceCollection
    {
        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));

        $query = Product::query()
            ->with(['categories', 'allergens'])
            ->where('is_active', true)
            ->where('is_archived', false);

        if ($request->filled('search')) {
            $search = trim((string) $request->string('search'));
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('ProductName', 'like', "%{$search}%")
                    ->orWhere('ProductDescription', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->integer('category_id');
            $query->whereHas('categories', function ($catQuery) use ($categoryId): void {
                $catQuery->where('category.CategoryID', $categoryId);
            });
        }

        if ($request->filled('min_price')) {
            $query->where('ProductPrice', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('ProductPrice', '<=', (float) $request->input('max_price'));
        }

        if ($request->filled('allergen_id')) {
            $allergenId = (int) $request->integer('allergen_id');
            $query->whereHas('allergens', function ($allergenQuery) use ($allergenId): void {
                $allergenQuery->where('allergens.AllergenID', $allergenId);
            });
        }

        if ($request->filled('exclude_allergens')) {
            $rawExclude = $request->input('exclude_allergens');
            $excludeIds = is_array($rawExclude)
                ? array_filter(array_map('intval', $rawExclude))
                : array_filter(array_map('intval', explode(',', (string) $rawExclude)));

            if ($excludeIds !== []) {
                $query->whereDoesntHave('allergens', function ($allergenQuery) use ($excludeIds): void {
                    $allergenQuery->whereIn('allergens.AllergenID', $excludeIds);
                });
            }
        }

        $products = $query->orderBy('ProductID')->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Show a single catalog product if visible to the caller.
     */
    public function showProduct(Product $product): ProductResource
    {
        Gate::authorize('view', $product);

        return new ProductResource($product->load(['categories', 'allergens', 'promoCode']));
    }

    /**
     * List active categories.
     */
    public function categories(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('CategoryName')
            ->get();

        return CategoryResource::collection($categories);
    }
}
