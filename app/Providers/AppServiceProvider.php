<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Purchase;
use App\Policies\DiscountCodePolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Purchase::class, OrderPolicy::class);
        Gate::policy(PromoCode::class, DiscountCodePolicy::class);

        RateLimiter::for('public-catalog', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('order-checkout', function (Request $request): Limit {
            $key = $request->user()?->UserID ?? $request->ip();

            return Limit::perMinute(10)->by((string) $key);
        });
    }
}
