@extends('layouts.app')

@section('title', 'Orders | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="page-shell">
        <p class="menu-eyebrow">{{ $isStaff ? 'Order management' : 'Your order history' }}</p>
        <h1>Orders</h1>

        <?php if (count($orders) > 0): ?>
            <?php foreach ($orders as $order): ?>
            <article class="data-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <strong>Order #{{ $order->PurchaseID }}</strong>
                        &bull; {{ $order->PurchaseDate?->toDateString() }}
                        <?php if ($isStaff && $order->user): ?>
                            &bull; {{ $order->user->email }}
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="status-badge">{{ $order->status }}</span>
                        <strong style="margin-left:10px;">{{ number_format((float) $order->PurchaseTotalPrice, 2) }} {{ $order->currency }}</strong>
                    </div>
                </div>

                <ul style="margin:12px 0;">
                    <?php foreach ($order->products as $product): ?>
                        <li>
                            {{ $product->ProductName }} &times; {{ $product->pivot->quantity }}
                            ({{ number_format((float) $product->pivot->line_total, 2) }} {{ $order->currency }})
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($order->appliedDiscounts->isNotEmpty()): ?>
                    <p style="color:#029E1E; margin:4px 0;">
                        Discount applied: {{ $order->appliedDiscounts->first()->code_snapshot }}
                        (-{{ number_format((float) $order->discount_total, 2) }} {{ $order->currency }})
                    </p>
                <?php endif; ?>

                <p style="color:#59636b; margin:6px 0;">
                    Mode: {{ $order->PurchaseIsDelivery ? 'Delivery' : 'Pickup' }}
                    <?php if ($order->deliveryMan): ?>
                        &bull; Courier: {{ $order->deliveryMan->DeliveryMenFirstName }} {{ $order->deliveryMan->DeliveryMenLastName }}
                    <?php endif; ?>
                </p>

                <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:12px;">
                    <?php if ($isStaff): ?>
                        <form action="{{ route('orders.status', $order) }}" method="POST" style="display:flex; gap:8px; align-items:center;">
                            <?= csrf_field() ?>
                            <?= method_field('PATCH') ?>
                            <select name="status" style="padding:8px; border:1px solid #d1d5db; border-radius:6px;">
                                <?php foreach (\App\Models\Purchase::STATUSES as $status): ?>
                                    <option value="{{ $status }}" <?= $order->status === $status ? 'selected' : '' ?>>{{ $status }}</option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn-secondary" type="submit">Update Status</button>
                        </form>

                        <?php if ($order->PurchaseIsDelivery && ! in_array($order->status, ['cancelled', 'refunded'], true)): ?>
                            <form action="{{ route('orders.assign-courier', $order) }}" method="POST" style="display:flex; gap:8px; align-items:center;">
                                <?= csrf_field() ?>
                                <?= method_field('PATCH') ?>
                                <select name="courier_id" style="padding:8px; border:1px solid #d1d5db; border-radius:6px;">
                                    <?php foreach ($couriers as $courier): ?>
                                        <option value="{{ $courier->DeliveryMenID }}" <?= $order->DeliveryMen_DeliveryMenID === $courier->DeliveryMenID ? 'selected' : '' ?>>
                                            {{ $courier->DeliveryMenFirstName }} {{ $courier->DeliveryMenLastName }}
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn-green" type="submit">Assign Courier</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (auth()->user()->can('cancel', $order)): ?>
                        <?php if (! in_array($order->status, ['fulfilled', 'cancelled', 'refunded'], true)): ?>
                            <form action="{{ route('orders.cancel', $order) }}" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="reason" value="Cancelled from web portal">
                                <button class="btn-primary" type="submit">Cancel Order</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="data-card">
                <p>No orders found yet.</p>
                <a class="btn-primary" href="{{ route('menu') }}">Start Ordering</a>
            </div>
        <?php endif; ?>

        <div class="pagination-wrap">
            {{ $orders->links() }}
        </div>
    </main>
@endsection
