@extends('layouts.app')

@section('title', $product->ProductName . ' | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="item-main">
        <section class="item-detail-card" aria-labelledby="item-title">
            <div class="item-detail-image">
                <img src="{{ route('menu.image', $product) }}" alt="{{ $product->ProductName }}">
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
                    &bull; <strong>Rating:</strong> {{ $product->ProductRating }}/5
                    &bull; <strong>In stock:</strong> {{ $product->stock_qty }}
                </p>

                @if ($product->allergens->isNotEmpty())
                    <div class="allergen-pills" aria-label="Allergens">
                        @foreach ($product->allergens as $allergen)
                            <span class="allergen-pill">{{ $allergen->AllergenName }}</span>
                        @endforeach
                    </div>
                @endif

                <div style="margin-top: 20px;">
                    @if ((int) $product->stock_qty > 0)
                        @auth
                            <form action="{{ route('cart.items.store') }}" method="POST" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->ProductID }}">
                                <label for="qty" style="font-weight:700;">Qty:</label>
                                <input id="qty" type="number" name="quantity" value="1" min="1" max="{{ $product->stock_qty }}" style="width:80px; padding:10px; border:1px solid #d1d5db; border-radius:6px;">
                                <button class="btn-green" type="submit">Add to cart</button>
                            </form>
                        @else
                            <a class="btn-green" href="{{ route('login') }}">Login to order</a>
                        @endauth
                    @else
                        <span class="status-badge">Out of stock</span>
                    @endif
                </div>

                <a class="item-back-link" href="{{ route('menu') }}">Back to the menu</a>
            </div>
        </section>
    </main>
@endsection
