<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DiscountCodeController;
use App\Http\Controllers\Admin\ExtensionController as AdminExtensionController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ExtensionController as ApiExtensionController;
use App\Http\Controllers\Api\OrderController;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('throttle:public-catalog')->group(function (): void {
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{product}', [CatalogController::class, 'showProduct']);
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::get('/allergens', [ApiExtensionController::class, 'allergens']);
    Route::get('/cities', [ApiExtensionController::class, 'cities']);
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/addresses', [ApiExtensionController::class, 'storeAddress']);

    Route::prefix('cart')->group(function (): void {
        Route::get('/', [CartController::class, 'show']);
        Route::post('/items', [CartController::class, 'addItem']);
        Route::patch('/items/{product}', [CartController::class, 'updateItem']);
        Route::delete('/items/{product}', [CartController::class, 'removeItem']);
        Route::post('/validate-discount', [CartController::class, 'validateDiscount']);
    });

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{purchase}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware(['throttle:order-checkout', 'can:create,'.Purchase::class]);
    Route::patch('/orders/{purchase}/status', [OrderController::class, 'transitionStatus'])
        ->middleware('can:updateStatus,purchase');
    Route::patch('/orders/{purchase}/assign-courier', [AdminExtensionController::class, 'assignCourier'])
        ->middleware('can:assignCourier,purchase');
    Route::post('/orders/{purchase}/archive', [OrderController::class, 'archive'])
        ->middleware('can:cancel,purchase');

    Route::prefix('admin')->group(function (): void {
        Route::get('/products', [AdminProductController::class, 'index'])
            ->middleware('can:create,'.Product::class);
        Route::post('/products', [AdminProductController::class, 'store'])
            ->middleware('can:create,'.Product::class);
        Route::get('/products/{product}', [AdminProductController::class, 'show'])
            ->middleware('can:update,product');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])
            ->middleware('can:update,product');
        Route::patch('/products/{product}', [AdminProductController::class, 'update'])
            ->middleware('can:update,product');
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])
            ->middleware('can:delete,product');

        Route::middleware('role:admin,manager')->group(function (): void {
            Route::get('/categories', [CategoryController::class, 'index']);
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::get('/categories/{category}', [CategoryController::class, 'show']);
            Route::put('/categories/{category}', [CategoryController::class, 'update']);
            Route::patch('/categories/{category}', [CategoryController::class, 'update']);

            Route::post('/allergens', [AdminExtensionController::class, 'storeAllergen']);
            Route::put('/products/{product}/allergens', [AdminExtensionController::class, 'syncProductAllergens']);
            Route::get('/couriers', [AdminExtensionController::class, 'couriers']);
            Route::post('/couriers', [AdminExtensionController::class, 'storeCourier']);
        });
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('role:admin');

        Route::get('/discount-codes', [DiscountCodeController::class, 'index'])
            ->middleware('can:viewAny,'.PromoCode::class);
        Route::post('/discount-codes', [DiscountCodeController::class, 'store'])
            ->middleware('can:create,'.PromoCode::class);
        Route::get('/discount-codes/{discount_code}', [DiscountCodeController::class, 'show'])
            ->middleware('can:viewAny,'.PromoCode::class);
        Route::put('/discount-codes/{discount_code}', [DiscountCodeController::class, 'update'])
            ->middleware('can:update,discount_code');
        Route::patch('/discount-codes/{discount_code}', [DiscountCodeController::class, 'update'])
            ->middleware('can:update,discount_code');
        Route::delete('/discount-codes/{discount_code}', [DiscountCodeController::class, 'destroy'])
            ->middleware('can:delete,discount_code');
    });

    Route::prefix('reports')->middleware('role:admin,manager')->group(function (): void {
        Route::get('/revenue-by-category', [ReportController::class, 'revenueByCategory']);
        Route::get('/top-products', [ReportController::class, 'topProducts']);
        Route::get('/top-customers', [ReportController::class, 'topCustomers']);
        Route::get('/discount-usage', [ReportController::class, 'discountUsage']);
        Route::get('/cancelled-refunded', [ReportController::class, 'cancelledAndRefunded']);
        Route::get('/order-value-stats', [ReportController::class, 'orderValueStats']);
        Route::get('/low-stock', [ReportController::class, 'lowStock']);
        Route::get('/status-audit', [ReportController::class, 'statusAudit']);
        Route::get('/order-details', [ReportController::class, 'orderDetails']);
        Route::get('/active-carts', [ReportController::class, 'activeCarts']);
        Route::get('/orders/export', [ReportController::class, 'exportOrdersCsv']);
    });
});
