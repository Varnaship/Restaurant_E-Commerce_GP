@extends('layouts.app')

@section('title', 'Shopping Cart | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="page-shell">
        <p class="menu-eyebrow">Your order</p>
        <h1>Shopping Cart</h1>

        <?php if ($cart->items->isEmpty()): ?>
            <div class="data-card">
                <p>Your cart is currently empty.</p>
                <a class="btn-primary" href="{{ route('menu') }}">Browse Menu</a>
            </div>
        <?php else: ?>
            <div class="data-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Dish</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Line Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart->items as $item): ?>
                            <tr>
                                <td>
                                    <a href="{{ route('menu.item', $item->product) }}">
                                        <strong>{{ $item->product->ProductName }}</strong>
                                    </a>
                                </td>
                                <td>{{ number_format((float) $item->product->ProductPrice, 2) }} {{ $item->product->currency }}</td>
                                <td>
                                    <form action="{{ route('cart.items.update', $item->product) }}" method="POST" style="display:flex; gap:8px; align-items:center;">
                                        <?= csrf_field() ?>
                                        <?= method_field('PATCH') ?>
                                        <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock_qty }}" style="width:70px; padding:6px; border:1px solid #d1d5db; border-radius:6px;">
                                        <button class="btn-secondary" type="submit">Update</button>
                                    </form>
                                </td>
                                <td>{{ number_format((float) $item->product->ProductPrice * $item->quantity, 2) }} {{ $item->product->currency }}</td>
                                <td>
                                    <form action="{{ route('cart.items.destroy', $item->product) }}" method="POST">
                                        <?= csrf_field() ?>
                                        <?= method_field('DELETE') ?>
                                        <button class="btn-primary" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="two-col-grid">
                <section class="data-card">
                    <h2>Promo Code</h2>
                    <form action="{{ route('cart.index') }}" method="GET" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                        <div class="filter-field" style="flex:1;">
                            <label for="promo-input">Code</label>
                            <input id="promo-input" type="text" name="promo_code" value="{{ $promoCode }}" placeholder="e.g. WELCOME10">
                        </div>
                        <button class="btn-secondary" type="submit">Apply Code</button>
                    </form>

                    <?php if ($discountError): ?>
                        <p style="color:#b52c25; font-weight:700;">{{ $discountError }}</p>
                    <?php endif; ?>

                    <div style="margin-top:18px;">
                        <p><strong>Subtotal:</strong> {{ number_format($subtotal, 2) }} {{ $cart->currency }}</p>
                        <?php if ($discountPreview): ?>
                            <p style="color:#029E1E;">
                                <strong>Discount ({{ $discountPreview['promo_code']->PromoCodeName }}):</strong>
                                -{{ number_format($discountPreview['discount_amount'], 2) }} {{ $cart->currency }}
                                @if ($discountPreview['eligible_subtotal'] < $subtotal)
                                    <span>(applied to {{ number_format($discountPreview['eligible_subtotal'], 2) }} {{ $cart->currency }} eligible items)</span>
                                @endif
                            </p>
                            <p style="font-size:1.2rem;">
                                <strong>Total:</strong> {{ number_format($discountPreview['final_total'], 2) }} {{ $cart->currency }}
                            </p>
                        <?php else: ?>
                            <p style="font-size:1.2rem;">
                                <strong>Total:</strong> {{ number_format($subtotal, 2) }} {{ $cart->currency }}
                            </p>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="data-card">
                    <h2>Checkout</h2>
                    <form action="{{ route('orders.store') }}" method="POST" style="display:grid; gap:12px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="currency" value="{{ $cart->currency }}">
                        <input type="hidden" name="discount_code" value="{{ $discountPreview ? $discountPreview['promo_code']->PromoCodeName : old('discount_code') }}">

                        <div class="filter-field">
                            <label for="checkout-email">Contact Email</label>
                            <input id="checkout-email" type="email" name="contact_email" value="{{ old('contact_email', $user->email) }}" required>
                        </div>

                        <div class="filter-field">
                            <label for="checkout-phone">Contact Phone</label>
                            <input id="checkout-phone" type="text" name="contact_phone" value="{{ old('contact_phone', $user->phone ?: '+359888100000') }}" required>
                        </div>

                        <div class="filter-field">
                            <label>
                                <input type="checkbox" name="is_delivery" value="1" <?= old('is_delivery', true) ? 'checked' : '' ?>>
                                Home Delivery (uncheck for restaurant pickup)
                            </label>
                        </div>

                        <div class="filter-field">
                            <label for="checkout-addr-id">Saved Address</label>
                            <select id="checkout-addr-id" name="delivery_address_id">
                                <option value="">-- Select address --</option>
                                <?php foreach ($addresses as $address): ?>
                                    <option value="{{ $address->AddressID }}" <?= (int) old('delivery_address_id', $user->Adress_AddressID) === $address->AddressID ? 'selected' : '' ?>>
                                        {{ $address->city?->CityName }} — {{ $address->AddressName }}
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="checkout-shipping">Delivery Instructions / Street Note</label>
                            <input id="checkout-shipping" type="text" name="shipping_address" value="{{ old('shipping_address', $user->address?->AddressName) }}" placeholder="Building, floor, entrance">
                        </div>

                        <div class="filter-field">
                            <label for="checkout-notes">Order Notes</label>
                            <textarea id="checkout-notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                        </div>

                        <button class="btn-green" type="submit">Place Order</button>
                    </form>
                </section>
            </div>
        <?php endif; ?>
    </main>
@endsection
