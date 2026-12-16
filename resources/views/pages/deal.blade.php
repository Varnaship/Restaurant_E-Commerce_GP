@extends('layouts.app')

@section('title', $deal->PromoCodeName . ' | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="item-main">
        <section class="item-detail-card" aria-labelledby="deal-title">
            <div class="item-detail-image">
                <img src="{{ asset('images/restaurant-logo.jpg') }}" alt="Food Chain Varnaship deal">
            </div>
            <div class="item-detail-copy">
                <p class="menu-eyebrow">Weekly promo code</p>
                <h1 id="deal-title">{{ $deal->PromoCodeName }}</h1>
                <p>
                    <?php if ($deal->discount_type === \App\Models\PromoCode::TYPE_PERCENT): ?>
                        Discount: <strong>{{ number_format((float) $deal->discount_value, 0) }}%</strong> off your order.
                    <?php else: ?>
                        Discount: <strong>{{ number_format((float) $deal->discount_value, 2) }} BGN</strong> off your order.
                    <?php endif; ?>
                </p>
                <p>
                    <strong>Minimum order:</strong> {{ number_format((float) $deal->min_order_amount, 2) }} BGN
                    <?php if ($deal->valid_to): ?>
                        &bull; <strong>Valid until:</strong> {{ $deal->valid_to->format('Y-m-d') }}
                    <?php endif; ?>
                </p>

                @if ($deal->scopedCategories->isNotEmpty())
                    <p><strong>Applies to categories:</strong></p>
                    <ul>
                        @foreach ($deal->scopedCategories as $category)
                            <li>
                                <a href="{{ route('menu', ['category' => $category->CategoryID]) }}">{{ $category->CategoryName }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($deal->scopedProducts->isNotEmpty())
                    <p><strong>Applies to dishes:</strong></p>
                    <ul>
                        @foreach ($deal->scopedProducts as $product)
                            <li>
                                <a href="{{ route('menu.item', $product) }}">{{ $product->ProductName }}</a>
                                ({{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }})
                            </li>
                        @endforeach
                    </ul>
                @endif

                <?php if ($deal->products->isNotEmpty()): ?>
                    <p><strong>Featured dishes:</strong></p>
                    <ul>
                        <?php foreach ($deal->products as $product): ?>
                            <li>
                                <a href="{{ route('menu.item', $product) }}">{{ $product->ProductName }}</a>
                                ({{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }})
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <a class="item-back-link" href="{{ route('menu') }}">Back to the menu</a>
            </div>
        </section>
    </main>
@endsection
