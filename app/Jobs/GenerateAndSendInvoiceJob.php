<?php

namespace App\Jobs;

use App\Models\Purchase;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateAndSendInvoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $purchaseId) {}

    /**
     * Generate a simulated invoice file and log delivery.
     */
    public function handle(): void
    {
        $purchase = Purchase::with(['user', 'products', 'appliedDiscounts'])->findOrFail($this->purchaseId);

        $lines = [
            sprintf('INVOICE #%d', $purchase->PurchaseID),
            sprintf('Date: %s', $purchase->PurchaseDate?->toDateString() ?? now()->toDateString()),
            sprintf('Customer: %s (%s)', trim(($purchase->user?->UserFirstName ?? '').' '.($purchase->user?->UserLastName ?? '')), $purchase->contact_email ?: $purchase->user?->email),
            sprintf('Status: %s', $purchase->status),
            '----------------------------------------',
        ];

        foreach ($purchase->products as $product) {
            $lines[] = sprintf(
                '%s x%d @ %.2f %s = %.2f %s',
                $product->ProductName,
                (int) $product->pivot->quantity,
                (float) $product->pivot->unit_price,
                $purchase->currency,
                (float) $product->pivot->line_total,
                $purchase->currency
            );
        }

        $lines[] = '----------------------------------------';
        $lines[] = sprintf('Subtotal: %.2f %s', (float) $purchase->subtotal, $purchase->currency);
        $lines[] = sprintf('Discount: -%.2f %s', (float) $purchase->discount_total, $purchase->currency);
        $lines[] = sprintf('Total: %.2f %s', (float) $purchase->PurchaseTotalPrice, $purchase->currency);

        $path = "invoices/invoice_{$purchase->PurchaseID}.txt";
        Storage::disk('local')->put($path, implode("\n", $lines)."\n");

        Log::info('Simulated invoice generated and sent.', [
            'order_id' => $purchase->PurchaseID,
            'recipient' => $purchase->contact_email ?: $purchase->user?->email,
            'invoice_path' => $path,
            'total' => (float) $purchase->PurchaseTotalPrice,
            'currency' => $purchase->currency,
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('GenerateAndSendInvoiceJob failed.', [
            'purchase_id' => $this->purchaseId,
            'error' => $exception->getMessage(),
        ]);
    }
}
