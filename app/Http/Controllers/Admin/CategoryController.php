<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * List all categories paginated.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));

        return CategoryResource::collection(Category::orderBy('CategoryID')->paginate($perPage));
    }

    /**
     * Create a new category.
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $category = Category::create([
            'CategoryName' => $validated['name'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    /**
     * Show a single category.
     */
    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category);
    }

    /**
     * Update an existing category.
     */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $validated = $request->validated();

        $category->update([
            'CategoryName' => $validated['name'],
            'is_active' => $validated['is_active'] ?? $category->is_active,
        ]);

        return new CategoryResource($category->fresh());
    }

    /**
     * Delete a category if no products are linked to it.
     */
    public function destroy(Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            throw new BusinessRuleException('Cannot delete category while products are assigned to it.', 422);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted successfully.']);
    }
}
