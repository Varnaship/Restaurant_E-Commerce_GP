<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Jobs\GenerateAndSendInvoiceJob;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\Cart;
use App\Models\DeliveryMan;
use App\Models\OrderStatusHistory;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        public StoredProcedureService $storedProcedures,
        public CartService $cartService,
    ) {}

    /**
     * Place an order from the user's active cart via sp_checkout_create_order.
     *
     * @param  array<string, mixed>  $payload
     */
    public function placeOrderFromCart(User $user, array $payload): Purchase
    {
        $cart = Cart::where('user_id', $user->UserID)
            ->where('status', Cart::STATUS_ACTIVE)
            ->first();

        if ($cart === null) {
            throw new BusinessRuleException('Cannot place order from an empty cart.', 422);
        }

        $purchaseId = $this->storedProcedures->checkoutCreateOrder([
            'user_id' => $user->UserID,
            'cart_id' => $cart->id,
            'discount_code' => $payload['discount_code'] ?? null,
            'is_delivery' => (bool) ($payload['is_delivery'] ?? false),
            'delivery_address_id' => $payload['delivery_address_id'] ?? $user->Adress_AddressID,
            'contact_email' => $payload['contact_email'],
            'contact_phone' => $payload['contact_phone'],
            'shipping_address' => $payload['shipping_address'] ?? null,
            'currency' => $payload['currency'] ?? 'BGN',
            'notes' => $payload['notes'] ?? null,
        ]);

        $purchase = Purchase::with(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan'])
            ->findOrFail($purchaseId);

        SendOrderConfirmationJob::dispatch($purchase->PurchaseID)->afterCommit();
        GenerateAndSendInvoiceJob::dispatch($purchase->PurchaseID)->afterCommit();

        return $purchase;
    }

    /**
     * Transition an order status via sp_transition_order_status.
     */
    public function transitionStatus(Purchase $purchase, string $newStatus, User $actor, ?string $note = null): Purchase
    {
        $this->storedProcedures->transitionOrderStatus(
            $purchase->PurchaseID,
            $newStatus,
            $actor->UserID,
            $note
        );

        if ($newStatus === Purchase::STATUS_PAID) {
            GenerateAndSendInvoiceJob::dispatch($purchase->PurchaseID)->afterCommit();
        }

        return $purchase->fresh(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan']);
    }

    /**
     * Cancel and archive an order while preserving history via sp_cancel_and_archive_order.
     */
    public function cancelAndArchive(Purchase $purchase, User $actor, ?string $reason = null): Purchase
    {
        $this->storedProcedures->cancelAndArchiveOrder(
            $purchase->PurchaseID,
            $actor->UserID,
            $reason
        );

        return $purchase->fresh(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan']);
    }

    /**
     * Assign an active courier to a delivery order and append an audit entry.
     */
    public function assignCourier(Purchase $purchase, int $courierId, User $actor, ?string $note = null): Purchase
    {
        return DB::transaction(function () use ($purchase, $courierId, $actor, $note): Purchase {
            /** @var Purchase $lockedOrder */
            $lockedOrder = Purchase::lockForUpdate()->findOrFail($purchase->PurchaseID);

            if (! (bool) $lockedOrder->PurchaseIsDelivery) {
                throw new BusinessRuleException('Couriers can only be assigned to delivery orders.', 422);
            }

            if (in_array($lockedOrder->status, [Purchase::STATUS_CANCELLED, Purchase::STATUS_REFUNDED], true)) {
                throw new BusinessRuleException('Cannot assign courier to a cancelled or refunded order.', 422);
            }

            /** @var DeliveryMan $courier */
            $courier = DeliveryMan::findOrFail($courierId);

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
                'changed_by' => $actor->UserID,
                'stock_effect' => OrderStatusHistory::STOCK_NONE,
                'note' => $note
                    ?? sprintf('Assigned courier #%d (%s %s)', $courier->DeliveryMenID, $courier->DeliveryMenFirstName, $courier->DeliveryMenLastName),
                'created_at' => now(),
            ]);

            return $lockedOrder->fresh(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan']);
        });
    }
}
