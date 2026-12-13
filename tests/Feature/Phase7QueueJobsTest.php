<?php

use App\Exceptions\BusinessRuleException;
use App\Jobs\GenerateAndSendInvoiceJob;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTruncation::class);

test('order placement queues confirmation and invoice jobs and does not queue when checkout rolls back', function (): void {
    $this->seed(DatabaseSeeder::class);

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();

    $orderService = app(OrderService::class);

    // 1. Successful checkout queues both jobs
    Queue::fake();

    $cart = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $margherita->ProductID, 'quantity' => 2]);

    $purchase = $orderService->placeOrderFromCart($customer, [
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);

    Queue::assertPushed(SendOrderConfirmationJob::class, function (SendOrderConfirmationJob $job) use ($purchase): bool {
        return $job->purchaseId === $purchase->PurchaseID;
    });

    Queue::assertPushed(GenerateAndSendInvoiceJob::class, function (GenerateAndSendInvoiceJob $job) use ($purchase): bool {
        return $job->purchaseId === $purchase->PurchaseID;
    });

    // 2. Rolled-back checkout (insufficient stock) must NOT push any jobs
    Queue::fake();

    $margherita->update(['stock_qty' => 1]);
    $cart2 = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart2->id, 'product_id' => $margherita->ProductID, 'quantity' => 5]);

    expect(fn () => $orderService->placeOrderFromCart($customer, [
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]))->toThrow(BusinessRuleException::class);

    Queue::assertNothingPushed();
});

test('queued confirmation and invoice jobs generate simulated output files with accurate totals', function (): void {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');

    $customer = User::where('email', 'customer@restaurant.local')->firstOrFail();
    $margherita = Product::where('ProductName', 'Margherita')->firstOrFail();

    $cart = Cart::create(['user_id' => $customer->UserID, 'currency' => 'BGN', 'status' => Cart::STATUS_ACTIVE]);
    CartItem::create(['cart_id' => $cart->id, 'product_id' => $margherita->ProductID, 'quantity' => 2]);

    $purchase = app(OrderService::class)->placeOrderFromCart($customer, [
        'discount_code' => 'WELCOME10',
        'contact_email' => $customer->email,
        'contact_phone' => '+359888100003',
        'currency' => 'BGN',
    ]);

    // When QUEUE_CONNECTION=sync in phpunit.xml, jobs already executed; run explicitly too to verify idempotency
    (new SendOrderConfirmationJob($purchase->PurchaseID))->handle();
    (new GenerateAndSendInvoiceJob($purchase->PurchaseID))->handle();

    $confirmationPath = "confirmations/confirmation_{$purchase->PurchaseID}.json";
    $invoicePath = "invoices/invoice_{$purchase->PurchaseID}.txt";

    Storage::disk('local')->assertExists($confirmationPath);
    Storage::disk('local')->assertExists($invoicePath);

    $confirmationData = json_decode((string) Storage::disk('local')->get($confirmationPath), true);
    $invoiceContents = (string) Storage::disk('local')->get($invoicePath);

    expect($confirmationData['order_id'])->toBe($purchase->PurchaseID)
        ->and((float) $confirmationData['total'])->toBe(18.9)
        ->and($invoiceContents)->toContain("INVOICE #{$purchase->PurchaseID}")
        ->toContain('Margherita x2 @ 10.50 BGN = 21.00 BGN')
        ->toContain('Subtotal: 21.00 BGN')
        ->toContain('Discount: -2.10 BGN')
        ->toContain('Total: 18.90 BGN');
});
