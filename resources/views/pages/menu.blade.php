@extends('layouts.app')

@section('title', 'Our Menu | Food Chain Varnaship')
@section('meta_description', 'Explore pizzas, salads, burgers, sides, desserts, and drinks at Food Chain Varnaship.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="menu-main">
        <nav class="category-nav" aria-label="Menu categories">
            @foreach ($categories as $category)
                @if ($hasFilters)
                    <a href="{{ route('menu', array_merge(request()->query(), ['category' => $category->CategoryID])) }}">
                        {{ $category->CategoryName }}
                    </a>
                @else
                    <a href="#category-{{ $category->CategoryID }}">{{ $category->CategoryName }}</a>
                @endif
            @endforeach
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
                    @foreach ($categories as $category)
                        <option value="{{ $category->CategoryID }}" @selected($filters['category'] === $category->CategoryID)>
                            {{ $category->CategoryName }}
                        </option>
                    @endforeach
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
                    @foreach ($allergens as $allergen)
                        <label class="allergen-pill">
                            <input
                                type="checkbox"
                                name="exclude_allergens[]"
                                value="{{ $allergen->AllergenID }}"
                                @checked(in_array($allergen->AllergenID, $filters['exclude_allergens'], true))
                            >
                            {{ $allergen->AllergenName }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div style="display:flex; gap:8px;">
                <button class="btn-green" type="submit">Apply Filters</button>
                @if ($hasFilters)
                    <a class="btn-secondary" href="{{ route('menu') }}">Reset</a>
                @endif
            </div>
        </form>

        @if ($deals->isNotEmpty() && ! $hasFilters)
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
                    @php
                        $dealThemes = ['deal-pizza', 'deal-lunch', 'deal-salad'];
                    @endphp
                    @foreach ($deals as $index => $deal)
                        <article class="deal-card {{ $dealThemes[$index % count($dealThemes)] }}">
                            <span class="deal-label">Promo code</span>
                            <h3>{{ $deal->PromoCodeName }}</h3>
                            <p>
                                @if ($deal->discount_type === \App\Models\PromoCode::TYPE_PERCENT)
                                    Save {{ number_format((float) $deal->discount_value, 0) }}% on orders
                                @else
                                    Save {{ number_format((float) $deal->discount_value, 2) }} BGN off your order
                                @endif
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
                    @endforeach
                </div>
            </section>
        @endif

        <div class="product-catalog">
            @if ($hasFilters)
                <section class="product-category" aria-labelledby="filtered-title">
                    <div class="section-heading">
                        <div>
                            <p class="menu-eyebrow">Filtered results</p>
                            <h2 id="filtered-title">Menu Results ({{ $filteredProducts->total() }})</h2>
                        </div>
                    </div>

                    @if ($filteredProducts->isEmpty())
                        <p>No dishes matched your filters. Try adjusting your search or allergen selection.</p>
                    @else
                        <div class="product-grid">
                            @foreach ($filteredProducts as $product)
                                <a class="product-card" href="{{ route('menu.item', $product) }}">
                                    <span class="product-image">
                                        <img src="{{ route('menu.image', $product) }}" alt="{{ $product->ProductName }}" loading="lazy">
                                    </span>
                                    <span class="product-info">
                                        <strong>{{ $product->ProductName }}</strong>
                                        <span>{{ $product->ProductDescription }}</span>
                                        <b>{{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }}</b>
                                    </span>
                                </a>
                            @endforeach
                        </div>

                        <div class="pagination-wrap">
                            {{ $filteredProducts->links() }}
                        </div>
                    @endif
                </section>
            @else
                @foreach ($categorizedSections as $category)
                    <section class="product-category" id="category-{{ $category->CategoryID }}" aria-labelledby="cat-title-{{ $category->CategoryID }}">
                        <div class="section-heading">
                            <div>
                                <p class="menu-eyebrow">Fresh from our kitchen</p>
                                <h2 id="cat-title-{{ $category->CategoryID }}">{{ $category->CategoryName }}</h2>
                            </div>
                        </div>
                        <div class="product-grid">
                            @foreach ($category->products as $product)
                                <a class="product-card" href="{{ route('menu.item', $product) }}">
                                    <span class="product-image">
                                        <img src="{{ route('menu.image', $product) }}" alt="{{ $product->ProductName }}" loading="lazy">
                                    </span>
                                    <span class="product-info">
                                        <strong>{{ $product->ProductName }}</strong>
                                        <span>{{ $product->ProductDescription }}</span>
                                        <b>{{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }}</b>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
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
