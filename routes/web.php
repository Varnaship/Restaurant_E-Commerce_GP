<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\MenuController;
use App\Http\Controllers\Web\WebAdminController;
use App\Http\Controllers\Web\WebAuthController;
use App\Http\Controllers\Web\WebCartController;
use App\Http\Controllers\Web\WebOrderController;
use App\Models\Product;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/main.php', fn (): RedirectResponse => redirect()->route('home'));
Route::get('/contacts', [HomeController::class, 'contacts'])->name('contacts');
Route::get('/contacts.html', fn (): RedirectResponse => redirect()->route('contacts'));

Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu.php', fn (): RedirectResponse => redirect()->route('menu'));
Route::get('/menu/items/{product}', [MenuController::class, 'show'])->name('menu.item');
Route::get('/menu/items/{product}/image', [MenuController::class, 'image'])->name('menu.image');
Route::get('/menu/deals/{promoCode}', [MenuController::class, 'showDeal'])->name('menu.deal');

Route::get('/item.php', function (Request $request): RedirectResponse {
    if ($request->filled('deal')) {
        $slug = strtolower(str_replace('-', '', (string) $request->string('deal')));
        $promo = PromoCode::get()->first(
            static fn (PromoCode $code): bool => strtolower(str_replace('-', '', $code->PromoCodeName)) === $slug
        );

        if ($promo !== null) {
            return redirect()->route('menu.deal', $promo);
        }
    }

    if ($request->filled('item')) {
        $search = str_replace('-', ' ', (string) $request->string('item'));
        $product = Product::where('is_active', true)
            ->where('is_archived', false)
            ->where('ProductName', 'like', "%{$search}%")
            ->first();

        if ($product !== null) {
            return redirect()->route('menu.item', $product);
        }
    }

    return redirect()->route('menu');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.post');
    Route::post('/register', [WebAuthController::class, 'register'])->name('register.post');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    Route::get('/cart', [WebCartController::class, 'index'])->name('cart.index');
    Route::get('/cart.html', fn (): RedirectResponse => redirect()->route('cart.index'));
    Route::post('/cart/items', [WebCartController::class, 'addItem'])->name('cart.items.store');
    Route::patch('/cart/items/{product}', [WebCartController::class, 'updateItem'])->name('cart.items.update');
    Route::delete('/cart/items/{product}', [WebCartController::class, 'removeItem'])->name('cart.items.destroy');

    Route::get('/orders', [WebOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [WebOrderController::class, 'store'])->name('orders.store');
    Route::patch('/orders/{purchase}/status', [WebOrderController::class, 'transitionStatus'])->name('orders.status');
    Route::patch('/orders/{purchase}/assign-courier', [WebOrderController::class, 'assignCourier'])->name('orders.assign-courier');
    Route::post('/orders/{purchase}/cancel', [WebOrderController::class, 'cancel'])->name('orders.cancel');
});

Route::prefix('admin')->middleware(['auth', 'role:admin,manager'])->group(function (): void {
    Route::get('/', [WebAdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/products', [WebAdminController::class, 'storeProduct'])->name('admin.products.store');
    Route::delete('/products/{product}', [WebAdminController::class, 'archiveProduct'])->name('admin.products.archive');
    Route::post('/discount-codes', [WebAdminController::class, 'storeDiscountCode'])->name('admin.discounts.store');
    Route::get('/orders/export', [ReportController::class, 'exportOrdersCsv'])->name('admin.orders.export');
});
