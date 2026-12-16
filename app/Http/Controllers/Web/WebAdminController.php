<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscountCodeRequest;
use App\Http\Requests\Admin\UpsertProductRequest;
use App\Models\Allergen;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use App\Services\ReportService;
use App\Services\StoredProcedureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WebAdminController extends Controller
{
    public function __construct(
        public StoredProcedureService $storedProcedures,
        public ReportService $reports,
    ) {}

    /**
     * Render the admin/manager management & 10-report dashboard.
     */
    public function dashboard(Request $request): View
    {
        $from = $request->filled('from') ? (string) $request->string('from') : null;
        $to = $request->filled('to') ? (string) $request->string('to') : null;

        return view('pages.admin.dashboard', [
            'products' => Product::with(['categories', 'allergens'])->orderByDesc('ProductID')->paginate(10),
            'allProducts' => Product::where('is_archived', false)->orderBy('ProductName')->get(),
            'categories' => Category::orderBy('CategoryName')->get(),
            'allergens' => Allergen::orderBy('AllergenName')->get(),
            'promoCodes' => PromoCode::with(['scopedProducts', 'scopedCategories'])->orderByDesc('PromoCodeID')->get(),
            'filters' => ['from' => $from, 'to' => $to],
            'reportData' => [
                'revenueByCategory' => $this->reports->revenueByCategory($from, $to, null, null),
                'topProducts' => $this->reports->topProducts(5),
                'topCustomers' => $this->reports->topCustomers(5),
                'discountUsage' => $this->reports->discountUsageSummary(),
                'cancelledRefunded' => $this->reports->cancelledAndRefundedSummary(),
                'orderValueStats' => $this->reports->orderValueStatistics(),
                'lowStock' => $this->reports->lowStockProducts(20),
                'statusAudit' => $this->reports->statusAuditLog(10),
                'orderDetails' => $this->reports->detailedOrderLines(10),
                'activeCarts' => $this->reports->activeCartsSummary(),
            ],
        ]);
    }

    /**
     * Create a product using sp_upsert_product and optionally attach allergens.
     */
    public function storeProduct(UpsertProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        try {
            $productId = $this->storedProcedures->upsertProduct($request->validated());
            $allergenIds = array_filter(array_map('intval', (array) $request->input('allergen_ids', [])));
            if ($allergenIds !== []) {
                Product::findOrFail($productId)->allergens()->sync($allergenIds);
            }
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Product created successfully.');
    }

    /**
     * Archive a product (admin only).
     */
    public function archiveProduct(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->update([
            'is_active' => false,
            'is_archived' => true,
        ]);

        return back()->with('success', "Product '{$product->ProductName}' archived.");
    }

    /**
     * Create a new promo code.
     */
    public function storeDiscountCode(DiscountCodeRequest $request): RedirectResponse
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

        return back()->with('success', "Promo code '{$validated['code']}' created.");
    }
}
