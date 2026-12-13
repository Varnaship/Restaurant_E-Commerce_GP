<?php

namespace App\Jobs;

use App\Models\Purchase;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SendOrderConfirmationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $purchaseId) {}

    /**
     * Execute the simulated order confirmation dispatch.
     */
    public function handle(): void
    {
        $purchase = Purchase::with(['user', 'products'])->findOrFail($this->purchaseId);

        $recipient = $purchase->contact_email ?: $purchase->user?->email;
        $payload = [
            'order_id' => $purchase->PurchaseID,
            'recipient' => $recipient,
            'status' => $purchase->status,
            'subtotal' => (float) $purchase->subtotal,
            'discount_total' => (float) $purchase->discount_total,
            'total' => (float) $purchase->PurchaseTotalPrice,
            'currency' => $purchase->currency,
            'sent_at' => now()->toIso8601String(),
        ];

        Storage::disk('local')->put(
            "confirmations/confirmation_{$purchase->PurchaseID}.json",
            (string) json_encode($payload, JSON_PRETTY_PRINT)
        );

        Log::info('Simulated order confirmation sent.', $payload);
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('SendOrderConfirmationJob failed.', [
            'purchase_id' => $this->purchaseId,
            'error' => $exception->getMessage(),
        ]);
    }
}
