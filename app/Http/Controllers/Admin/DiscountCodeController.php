<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscountCodeRequest;
use App\Http\Resources\PromoCodeResource;
use App\Models\PromoCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DiscountCodeController extends Controller
{
    /**
     * List all discount codes.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PromoCode::class);

        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));

        return PromoCodeResource::collection(
            PromoCode::with(['scopedProducts:ProductID,ProductName', 'scopedCategories:CategoryID,CategoryName'])
                ->orderByDesc('PromoCodeID')
                ->paginate($perPage)
        );
    }

    /**
     * Create a new discount code.
     */
    public function store(DiscountCodeRequest $request): JsonResponse
    {
        Gate::authorize('create', PromoCode::class);

        $validated = $request->validated();

        $promo = PromoCode::create([
            'PromoCodeName' => $validated['code'],
            'PromoCodeUses' => $validated['usage_limit'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_to' => $validated['valid_to'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $promo->syncScopes(
            $validated['product_ids'] ?? null,
            $validated['category_ids'] ?? null
        );
        $promo->load(['scopedProducts:ProductID,ProductName', 'scopedCategories:CategoryID,CategoryName']);

        return (new PromoCodeResource($promo))->response()->setStatusCode(201);
    }

    /**
     * Show a single discount code.
     */
    public function show(PromoCode $discountCode): PromoCodeResource
    {
        Gate::authorize('viewAny', PromoCode::class);

        $discountCode->load(['scopedProducts:ProductID,ProductName', 'scopedCategories:CategoryID,CategoryName']);

        return new PromoCodeResource($discountCode);
    }

    /**
     * Update an existing discount code.
     */
    public function update(DiscountCodeRequest $request, PromoCode $discountCode): PromoCodeResource
    {
        Gate::authorize('update', $discountCode);

        $validated = $request->validated();

        $discountCode->update([
            'PromoCodeName' => $validated['code'],
            'PromoCodeUses' => $validated['usage_limit'] ?? $discountCode->PromoCodeUses,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'] ?? $discountCode->min_order_amount,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_to' => $validated['valid_to'] ?? null,
            'is_active' => $validated['is_active'] ?? $discountCode->is_active,
        ]);

        $discountCode->syncScopes(
            array_key_exists('product_ids', $validated) ? ($validated['product_ids'] ?? []) : null,
            array_key_exists('category_ids', $validated) ? ($validated['category_ids'] ?? []) : null
        );

        return new PromoCodeResource(
            $discountCode->fresh(['scopedProducts:ProductID,ProductName', 'scopedCategories:CategoryID,CategoryName'])
        );
    }

    /**
     * Deactivate or delete an unused discount code.
     */
    public function destroy(PromoCode $discountCode): JsonResponse
    {
        Gate::authorize('delete', $discountCode);

        if ($discountCode->appliedDiscounts()->exists() || $discountCode->products()->exists()) {
            $discountCode->update(['is_active' => false]);

            return response()->json([
                'message' => 'Discount code deactivated because it is referenced by existing records.',
            ]);
        }

        $discountCode->delete();

        return response()->json(['message' => 'Discount code deleted successfully.']);
    }
}
