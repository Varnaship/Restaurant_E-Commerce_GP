@extends('layouts.app')

@section('title', $product->ProductName . ' | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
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
        $categoryName = $product->categories->first()?->CategoryName ?? '';
        $productImage = asset('images/' . ($categoryImages[strtolower(trim($categoryName))] ?? 'restaurant-logo.jpg'));
    ?>
    <main class="item-main">
        <section class="item-detail-card" aria-labelledby="item-title">
            <div class="item-detail-image">
                <img src="{{ $productImage }}" alt="{{ $product->ProductName }}">
            </div>
            <div class="item-detail-copy">
                <p class="menu-eyebrow">
                    {{ $product->categories->pluck('CategoryName')->implode(' / ') ?: 'From our menu' }}
                </p>
                <h1 id="item-title">{{ $product->ProductName }}</h1>
                <p>{{ $product->ProductDescription }}</p>

                <p>
                    <strong>Price:</strong> {{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }}
                    &bull; <strong>Weight:</strong> {{ $product->ProductWeight }} g
                    
                </p>

                <?php if ($product->allergens->isNotEmpty()): ?>
                    <div class="allergen-pills" aria-label="Allergens">
                        <?php foreach ($product->allergens as $allergen): ?>
                            <span class="allergen-pill">{{ $allergen->AllergenName }}</span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 20px;">
                    <?php if ((int) $product->stock_qty > 0): ?>
                        <?php if (auth()->check()): ?>
                            <form action="{{ route('cart.items.store') }}" method="POST" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="{{ $product->ProductID }}">
                                <label for="qty" style="font-weight:700;">Qty:</label>
                                <input id="qty" type="number" name="quantity" value="1" min="1" max="{{ $product->stock_qty }}" style="width:80px; padding:10px; border:1px solid #d1d5db; border-radius:6px;">
                                <button class="btn-green" type="submit">Add to cart</button>
                            </form>
                        <?php else: ?>
                            <a class="btn-green" href="{{ route('login') }}">Login to order</a>
                        <?php endif; ?>
                    <?php else: ?>
                        {{-- Stock availability remains enforced; the stock status is hidden on this page. --}}
                    <?php endif; ?>
                </div>

                <a class="item-back-link" href="{{ route('menu') }}">Back to the menu</a>
            </div>
        </section>
    </main>
@endsection
