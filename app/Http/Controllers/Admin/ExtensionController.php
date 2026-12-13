<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Extension\AssignCourierRequest;
use App\Http\Requests\Extension\StoreCourierRequest;
use App\Http\Requests\Extension\SyncProductAllergensRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Allergen;
use App\Models\DeliveryMan;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Purchase;
use App\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ExtensionController extends Controller
{
    /**
     * Create a new allergen record.
     */
    public function storeAllergen(Request $request): JsonResponse
    {
        $request->merge([
            'name' => InputSanitizer::cleanText($request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:64'],
        ]);

        $allergen = Allergen::firstOrCreate(['AllergenName' => $validated['name']]);

        return response()->json([
            'data' => [
                'id' => $allergen->AllergenID,
                'name' => $allergen->AllergenName,
            ],
        ], 201);
    }

    /**
     * Synchronize allergens attached to a product.
     */
    public function syncProductAllergens(SyncProductAllergensRequest $request, Product $product): ProductResource
    {
        Gate::authorize('update', $product);

        $product->allergens()->sync($request->validated('allergen_ids'));

        return new ProductResource($product->load(['categories', 'allergens']));
    }

    /**
     * List all couriers (deliverymen).
     */
    public function couriers(): JsonResponse
    {
        $couriers = DeliveryMan::orderBy('DeliveryMenID')->get()->map(static fn (DeliveryMan $courier): array => [
            'id' => $courier->DeliveryMenID,
            'first_name' => $courier->DeliveryMenFirstName,
            'second_name' => $courier->DeliveryMenSecondName,
            'last_name' => $courier->DeliveryMenLastName,
            'phone' => $courier->phone,
            'is_active' => (bool) $courier->is_active,
        ]);

        return response()->json(['data' => $couriers]);
    }

    /**
     * Create a new delivery courier.
     */
    public function storeCourier(StoreCourierRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $courier = DeliveryMan::create([
            'DeliveryMenFirstName' => $validated['first_name'],
            'DeliveryMenSecondName' => $validated['second_name'] ?? null,
            'DeliveryMenLastName' => $validated['last_name'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'data' => [
                'id' => $courier->DeliveryMenID,
                'first_name' => $courier->DeliveryMenFirstName,
                'second_name' => $courier->DeliveryMenSecondName,
                'last_name' => $courier->DeliveryMenLastName,
                'phone' => $courier->phone,
                'is_active' => (bool) $courier->is_active,
            ],
        ], 201);
    }

    /**
     * Assign an active delivery courier to a delivery order and record audit history.
     */
    public function assignCourier(AssignCourierRequest $request, Purchase $purchase): OrderResource
    {
        Gate::authorize('assignCourier', $purchase);

        $validated = $request->validated();

        $updated = DB::transaction(function () use ($request, $purchase, $validated): Purchase {
            /** @var Purchase $lockedOrder */
            $lockedOrder = Purchase::lockForUpdate()->findOrFail($purchase->PurchaseID);

            if (! (bool) $lockedOrder->PurchaseIsDelivery) {
                throw new BusinessRuleException('Couriers can only be assigned to delivery orders.', 422);
            }

            if (in_array($lockedOrder->status, [Purchase::STATUS_CANCELLED, Purchase::STATUS_REFUNDED], true)) {
                throw new BusinessRuleException('Cannot assign courier to a cancelled or refunded order.', 422);
            }

            /** @var DeliveryMan $courier */
            $courier = DeliveryMan::findOrFail((int) $validated['courier_id']);

            if (! (bool) $courier->is_active) {
                throw new BusinessRuleException('Selected courier is inactive.', 422);
            }

            $lockedOrder->update([
                'DeliveryMen_DeliveryMenID' => $courier->DeliveryMenID,
            ]);

            OrderStatusHistory::create([
                'purchase_id' => $lockedOrder->PurchaseID,
                'from_status' => $lockedOrder->status,
                'to_status' => $lockedOrder->status,
                'changed_by' => $request->user()->UserID,
                'stock_effect' => OrderStatusHistory::STOCK_NONE,
                'note' => $validated['note']
                    ?? sprintf('Assigned courier #%d (%s %s)', $courier->DeliveryMenID, $courier->DeliveryMenFirstName, $courier->DeliveryMenLastName),
                'created_at' => now(),
            ]);

            return $lockedOrder->fresh(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan']);
        });

        return new OrderResource($updated);
    }
}
