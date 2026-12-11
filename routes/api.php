<?php

use App\Http\Controllers\Api\AuthController;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use Illuminate\Http\JsonResponse;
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
    Route::get('/products', function (): JsonResponse {
        $products = Product::query()
            ->where('is_active', true)
            ->where('is_archived', false)
            ->paginate(15);

        return response()->json($products);
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/orders', function (): JsonResponse {
        return response()->json(['message' => 'Checkout endpoint ready.'], 201);
    })->middleware(['throttle:order-checkout', 'can:create,'.Purchase::class]);

    Route::patch('/orders/{purchase}/status', function (Purchase $purchase): JsonResponse {
        return response()->json(['order_id' => $purchase->PurchaseID, 'status' => $purchase->status]);
    })->middleware('can:updateStatus,purchase');

    Route::prefix('admin')->group(function (): void {
        Route::post('/products', function (): JsonResponse {
            return response()->json(['message' => 'Product creation authorized.'], 201);
        })->middleware('can:create,'.Product::class);

        Route::delete('/products/{product}', function (Product $product): JsonResponse {
            return response()->json(['message' => 'Product deletion authorized.']);
        })->middleware('can:delete,product');

        Route::post('/discount-codes', function (): JsonResponse {
            return response()->json(['message' => 'Discount code creation authorized.'], 201);
        })->middleware('can:create,'.PromoCode::class);
    });
});
