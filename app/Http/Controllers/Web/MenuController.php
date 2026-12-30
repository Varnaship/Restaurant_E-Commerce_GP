<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Allergen;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class MenuController extends Controller
{
    /**
     * Render the dynamic menu page populated from categories, products, allergens, and promo deals.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $selectedCategoryId = $request->filled('category') ? (int) $request->integer('category') : null;
        $minPrice = $request->filled('min_price') ? (float) $request->input('min_price') : null;
        $maxPrice = $request->filled('max_price') ? (float) $request->input('max_price') : null;
        $excludedAllergens = array_values(array_filter(array_map('intval', (array) $request->input('exclude_allergens', []))));

        $hasFilters = $search !== ''
            || $selectedCategoryId !== null
            || $minPrice !== null
            || $maxPrice !== null
            || $excludedAllergens !== [];

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('CategoryID')
            ->get();

        $allergens = Allergen::orderBy('AllergenName')->get();

        $deals = PromoCode::query()
            ->with(['scopedProducts:ProductID,ProductName', 'scopedCategories:CategoryID,CategoryName'])
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q): void {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', now());
            })
            ->where(function ($q): void {
                $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->orderBy('PromoCodeID')
            ->get();

        $filteredProducts = null;
        $categorizedSections = collect();

        if ($hasFilters) {
            $query = Product::query()
                ->with(['categories', 'allergens'])
                ->where('is_active', true)
                ->where('is_archived', false);

            if ($search !== '') {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('ProductName', 'like', "%{$search}%")
                        ->orWhere('ProductDescription', 'like', "%{$search}%");
                });
            }

            if ($selectedCategoryId !== null) {
                $query->whereHas('categories', function ($q) use ($selectedCategoryId): void {
                    $q->where('category.CategoryID', $selectedCategoryId);
                });
            }

            if ($minPrice !== null) {
                $query->where('ProductPrice', '>=', $minPrice);
            }

            if ($maxPrice !== null) {
                $query->where('ProductPrice', '<=', $maxPrice);
            }

            if ($excludedAllergens !== []) {
                $query->whereDoesntHave('allergens', function ($q) use ($excludedAllergens): void {
                    $q->whereIn('allergens.AllergenID', $excludedAllergens);
                });
            }

            $filteredProducts = $query->orderBy('ProductName')->paginate(12)->withQueryString();
        } else {
            $categorizedSections = Category::query()
                ->where('is_active', true)
                ->with(['products' => function ($q): void {
                    $q->where('is_active', true)
                        ->where('is_archived', false)
                        ->with('allergens')
                        ->orderBy('ProductID');
                }])
                ->orderBy('CategoryID')
                ->get()
                ->filter(static fn (Category $category): bool => $category->products->isNotEmpty());
        }

        return view('pages.menu', [
            'categories' => $categories,
            'allergens' => $allergens,
            'deals' => $deals,
            'hasFilters' => $hasFilters,
            'filteredProducts' => $filteredProducts,
            'categorizedSections' => $categorizedSections,
            'filters' => [
                'search' => $search,
                'category' => $selectedCategoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'exclude_allergens' => $excludedAllergens,
            ],
        ]);
    }

    /**
     * Render a single product detail page with live stock, allergens, and add-to-cart form.
     */
    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        $product->load(['categories', 'allergens', 'promoCode']);

        return view('pages.item', [
            'product' => $product,
        ]);
    }

    /**
     * Render a promo deal detail page with eligible/featured products.
     */
    public function showDeal(PromoCode $promoCode): View
    {
        $promoCode->load([
            'products' => function ($q): void {
                $q->where('is_active', true)->where('is_archived', false);
            },
            'scopedProducts' => function ($q): void {
                $q->where('is_active', true)->where('is_archived', false);
            },
            'scopedCategories' => function ($q): void {
                $q->where('is_active', true);
            },
        ]);

        return view('pages.deal', [
            'deal' => $promoCode,
        ]);
    }

    /**
     * Serve product image bytes when valid, or fall back to the restaurant logo.
     */
    public function image(Product $product): Response|BinaryFileResponse
    {
        $blob = $product->ProductImage;

        if (is_string($blob) && strlen($blob) > 16) {
            $mime = null;
            if (str_starts_with($blob, "\xFF\xD8\xFF")) {
                $mime = 'image/jpeg';
            } elseif (str_starts_with($blob, "\x89PNG\r\n\x1A\n")) {
                $mime = 'image/png';
            } elseif (str_starts_with($blob, 'GIF8')) {
                $mime = 'image/gif';
            } elseif (str_starts_with($blob, 'RIFF') && substr($blob, 8, 4) === 'WEBP') {
                $mime = 'image/webp';
            }

            if ($mime !== null) {
                return response($blob, 200, [
                    'Content-Type' => $mime,
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
        }

        return response()->file(public_path('images/restaurant-logo.jpg'));
    }
}
