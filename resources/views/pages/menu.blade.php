@extends('layouts.app')

@section('title', 'Our Menu | Food Chain Varnaship')
@section('meta_description', 'Explore pizzas, salads, burgers, sides, desserts, and drinks at Food Chain Varnaship.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="menu-main">
        <?php
            $categoryImages = [
                'pizza' => 'Pizza.webp',
                'burger' => 'Burger.webp', 'burgers' => 'Burger.webp',
                'salad' => 'Salad.webp', 'salads' => 'Salad.webp',
                'drink' => 'Drink.webp', 'drinks' => 'Drink.webp',
                'dessert' => 'Dessert.jpeg', 'desserts' => 'Dessert.jpeg',
                'side' => 'Side.webp', 'sides' => 'Side.webp',
                'pasta' => 'Pasta.webp', 'vegetarian' => 'Vegetarian.webp',
            ];
            $categoryImage = static fn ($name) => asset('images/' . ($categoryImages[strtolower(trim($name))] ?? 'restaurant-logo.jpg'));
        ?>
        <nav class="category-nav" aria-label="Menu categories">
            <?php foreach ($categories as $category):
                if ($hasFilters): ?>
                    <a href="{{ route('menu', array_merge(request()->query(), ['category' => $category->CategoryID])) }}">
                        {{ $category->CategoryName }}
                    </a>
                <?php else: ?>
                    <a href="#category-{{ $category->CategoryID }}">{{ $category->CategoryName }}</a>
                <?php endif;
             endforeach; ?>
        </nav>

        <form class="filter-bar" method="GET" action="{{ route('menu') }}">
            <div class="filter-field">
                <label for="filter-search">Search</label>
                <input id="filter-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Dish name or description">
            </div>

            <div class="filter-field">
                <label for="filter-category">Category</label>
                <select id="filter-category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="{{ $category->CategoryID }}" <?= $filters['category'] === $category->CategoryID ? 'selected' : '' ?>>
                            {{ $category->CategoryName }}
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="filter-min-price">Min price</label>
                <input id="filter-min-price" type="number" step="0.01" min="0" name="min_price" value="{{ $filters['min_price'] }}" style="width:110px;">
            </div>

            <div class="filter-field">
                <label for="filter-max-price">Max price</label>
                <input id="filter-max-price" type="number" step="0.01" min="0" name="max_price" value="{{ $filters['max_price'] }}" style="width:110px;">
            </div>

            <div class="filter-field" style="flex: 1 1 260px;">
                <span>Exclude allergens</span>
                <div class="allergen-pills">
                    <?php foreach ($allergens as $allergen): ?>
                        <label class="allergen-pill">
                            <input
                                type="checkbox"
                                name="exclude_allergens[]"
                                value="{{ $allergen->AllergenID }}"
                                <?= in_array($allergen->AllergenID, $filters['exclude_allergens'], true) ? 'checked' : '' ?>
                            >
                            {{ $allergen->AllergenName }}
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="display:flex; gap:8px;">
                <button class="btn-green" type="submit">Apply Filters</button>
                <?php if ($hasFilters): ?>
                    <a class="btn-secondary" href="{{ route('menu') }}">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($deals->isNotEmpty() && ! $hasFilters): ?>
            <section class="deals-section" aria-labelledby="deals-title">
                <div class="section-heading">
                    <div>
                        <p class="menu-eyebrow">Limited-time favorites</p>
                        <h2 id="deals-title">Deals of the week</h2>
                    </div>
                    <div class="carousel-controls">
                        <button class="carousel-button deals-prev" type="button" aria-label="Previous deals">&larr;</button>
                        <button class="carousel-button deals-next" type="button" aria-label="Next deals">&rarr;</button>
                    </div>
                </div>

                <div class="deals-track" role="region" aria-roledescription="carousel" aria-label="Deals of the week">
                    <?php
                        $dealThemes = ['deal-pizza', 'deal-lunch', 'deal-salad'];
                     foreach ($deals as $index => $deal): ?>
                        <article class="deal-card {{ $dealThemes[$index % count($dealThemes)] }}">
                            <span class="deal-label">Promo code</span>
                            <h3>{{ $deal->PromoCodeName }}</h3>
                            <p>
                                <?php if ($deal->discount_type === \App\Models\PromoCode::TYPE_PERCENT): ?>
                                    Save {{ number_format((float) $deal->discount_value, 0) }}% on orders
                                <?php else: ?>
                                    Save {{ number_format((float) $deal->discount_value, 2) }} BGN off your order
                                <?php endif; ?>
                                @if ($deal->isScoped())
                                    Valid on
                                    @if ($deal->scopedCategories->isNotEmpty())
                                        {{ $deal->scopedCategories->pluck('CategoryName')->implode(', ') }}
                                    @endif
                                    @if ($deal->scopedCategories->isNotEmpty() && $deal->scopedProducts->isNotEmpty())
                                        and
                                    @endif
                                    @if ($deal->scopedProducts->isNotEmpty())
                                        {{ $deal->scopedProducts->pluck('ProductName')->implode(', ') }}
                                    @endif
                                    items.
                                @endif
                                @if ((float) $deal->min_order_amount > 0)
                                    Min spend {{ number_format((float) $deal->min_order_amount, 2) }} BGN.
                                @else
                                    No minimum spend.
                                @endif
                            </p>
                            <p class="deal-price">
                                Use code: {{ $deal->PromoCodeName }}
                            </p>
                            <a href="{{ route('menu.deal', $deal) }}">See the deal <span aria-hidden="true">&rarr;</span></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="product-catalog">
            <?php if ($hasFilters): ?>
                <section class="product-category" aria-labelledby="filtered-title">
                    <div class="section-heading">
                        <div>
                            <p class="menu-eyebrow">Filtered results</p>
                            <h2 id="filtered-title">Menu Results ({{ $filteredProducts->total() }})</h2>
                        </div>
                    </div>

                    <?php if ($filteredProducts->isEmpty()): ?>
                        <p>No dishes matched your filters. Try adjusting your search or allergen selection.</p>
                    <?php else: ?>
                        <div class="product-grid">
                            <?php foreach ($filteredProducts as $product): ?>
                                <a class="product-card" href="{{ route('menu.item', $product) }}">
                                    <span class="product-image">
                                        <img src="{{ $categoryImage($filters['category'] ? ($categories->firstWhere('CategoryID', $filters['category'])?->CategoryName ?? '') : ($product->categories->first()?->CategoryName ?? '')) }}" alt="{{ $product->ProductName }}" loading="lazy">
                                    </span>
                                    <span class="product-info">
                                        <strong>{{ $product->ProductName }}</strong>
                                        <span>{{ $product->ProductDescription }}</span>
                                        <b>{{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }}</b>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="pagination-wrap">
                            {{ $filteredProducts->links() }}
                        </div>
                    <?php endif; ?>
                </section>
            <?php else:
                 foreach ($categorizedSections as $category): ?>
                    <section class="product-category" id="category-{{ $category->CategoryID }}" aria-labelledby="cat-title-{{ $category->CategoryID }}">
                        <div class="section-heading">
                            <div>
                                <h2 id="cat-title-{{ $category->CategoryID }}">{{ $category->CategoryName }}</h2>
                            </div>
                        </div>
                        <div class="product-grid">
                            <?php foreach ($category->products as $product): ?>
                                <a class="product-card" href="{{ route('menu.item', $product) }}">
                                    <span class="product-image">
                                        <img src="{{ $categoryImage($category->CategoryName) }}" alt="{{ $product->ProductName }}" loading="lazy">
                                    </span>
                                    <span class="product-info">
                                        <strong>{{ $product->ProductName }}</strong>
                                        <span>{{ $product->ProductDescription }}</span>
                                        <b>{{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }}</b>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach;
                 endif; ?>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        const dealsTrack = document.querySelector('.deals-track');
        const previousDeals = document.querySelector('.deals-prev');
        const nextDeals = document.querySelector('.deals-next');

        if (dealsTrack && previousDeals && nextDeals) {
            previousDeals.addEventListener('click', () => {
                dealsTrack.scrollBy({ left: -dealsTrack.clientWidth, behavior: 'smooth' });
            });

            nextDeals.addEventListener('click', () => {
                dealsTrack.scrollBy({ left: dealsTrack.clientWidth, behavior: 'smooth' });
            });
        }
    </script>
@endpush
