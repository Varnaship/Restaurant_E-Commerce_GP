@extends('layouts.app')

@section('title', 'Admin Dashboard | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="page-shell">
        <p class="menu-eyebrow">Staff Operations &amp; Analytics</p>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:24px;">
            <h1 style="margin:0;">Admin &amp; Manager Dashboard</h1>
            <a class="btn-green" href="{{ route('admin.orders.export', request()->only(['from', 'to'])) }}">Download Orders CSV</a>
        </div>

        <div class="two-col-grid">
            <section class="data-card">
                <h2>Add Product (Stored Procedure)</h2>
                <form action="{{ route('admin.products.store') }}" method="POST" style="display:grid; gap:10px;">
                    <?= csrf_field() ?>
                    <div class="filter-field">
                        <label for="p-cat">Category</label>
                        <select id="p-cat" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="{{ $category->CategoryID }}">{{ $category->CategoryName }}</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="p-name">Product Name</label>
                        <input id="p-name" type="text" name="name" required>
                    </div>
                    <div class="filter-field">
                        <label for="p-desc">Description</label>
                        <input id="p-desc" type="text" name="description">
                    </div>
                    <div style="display:flex; gap:10px;">
                        <div class="filter-field" style="flex:1;">
                            <label for="p-price">Price</label>
                            <input id="p-price" type="number" step="0.01" min="0" name="price" required>
                        </div>
                        <div class="filter-field" style="flex:1;">
                            <label for="p-stock">Stock</label>
                            <input id="p-stock" type="number" min="0" name="stock_qty" value="25" required>
                        </div>
                        <div class="filter-field" style="width:90px;">
                            <label for="p-curr">Currency</label>
                            <select id="p-curr" name="currency">
                                <option value="BGN">BGN</option>
                                <option value="EUR">EUR</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                    </div>
                    <div class="filter-field">
                        <span>Allergens</span>
                        <div class="allergen-pills">
                            <?php foreach ($allergens as $allergen): ?>
                                <label class="allergen-pill">
                                    <input type="checkbox" name="allergen_ids[]" value="{{ $allergen->AllergenID }}">
                                    {{ $allergen->AllergenName }}
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button class="btn-green" type="submit">Save Product</button>
                </form>
            </section>

            <section class="data-card">
                <h2>Add Promo Code</h2>
                <form action="{{ route('admin.discounts.store') }}" method="POST" style="display:grid; gap:10px;">
                    <?= csrf_field() ?>
                    <div class="filter-field">
                        <label for="d-code">Code</label>
                        <input id="d-code" type="text" name="code" placeholder="SPRING15" required>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <div class="filter-field" style="flex:1;">
                            <label for="d-type">Type</label>
                            <select id="d-type" name="discount_type">
                                <option value="percent">Percent</option>
                                <option value="fixed">Fixed</option>
                            </select>
                        </div>
                        <div class="filter-field" style="flex:1;">
                            <label for="d-val">Value</label>
                            <input id="d-val" type="number" step="0.01" min="0" name="discount_value" required>
                        </div>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <div class="filter-field" style="flex:1;">
                            <label for="d-min">Min Order</label>
                            <input id="d-min" type="number" step="0.01" min="0" name="min_order_amount" value="0">
                        </div>
                        <div class="filter-field" style="flex:1;">
                            <label for="d-lim">Usage Limit</label>
                            <input id="d-lim" type="number" min="1" name="usage_limit">
                        </div>
                    </div>
                    <div class="filter-field">
                        <span>Restrict to Categories (optional)</span>
                        <div class="allergen-pills">
                            @foreach ($categories as $category)
                                <label class="allergen-pill">
                                    <input type="checkbox" name="category_ids[]" value="{{ $category->CategoryID }}">
                                    {{ $category->CategoryName }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="filter-field">
                        <span>Restrict to Products (optional)</span>
                        <div class="allergen-pills">
                            @foreach ($allProducts as $productOption)
                                <label class="allergen-pill">
                                    <input type="checkbox" name="product_ids[]" value="{{ $productOption->ProductID }}">
                                    {{ $productOption->ProductName }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <button class="btn-primary" type="submit">Create Promo Code</button>
                </form>
            </section>
        </div>

        <section class="data-card">
            <h2>Promo Codes</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Min Eligible</th>
                        <th>Scope</th>
                        <th>Used</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($promoCodes as $promo)
                        <tr>
                            <td><strong>{{ $promo->PromoCodeName }}</strong></td>
                            <td>
                                @if ($promo->discount_type === \App\Models\PromoCode::TYPE_PERCENT)
                                    {{ number_format((float) $promo->discount_value, 0) }}%
                                @else
                                    {{ number_format((float) $promo->discount_value, 2) }} BGN
                                @endif
                            </td>
                            <td>{{ number_format((float) $promo->min_order_amount, 2) }} BGN</td>
                            <td>
                                @if (! $promo->isScoped())
                                    All items (order-wide)
                                @else
                                    @if ($promo->scopedCategories->isNotEmpty())
                                        Categories: {{ $promo->scopedCategories->pluck('CategoryName')->implode(', ') }}
                                    @endif
                                    @if ($promo->scopedCategories->isNotEmpty() && $promo->scopedProducts->isNotEmpty())
                                        &bull;
                                    @endif
                                    @if ($promo->scopedProducts->isNotEmpty())
                                        Products: {{ $promo->scopedProducts->pluck('ProductName')->implode(', ') }}
                                    @endif
                                @endif
                            </td>
                            <td>{{ $promo->used_count }}{{ $promo->usage_limit ? ' / ' . $promo->usage_limit : '' }}</td>
                            <td>{{ $promo->is_active ? 'Active' : 'Inactive' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="data-card">
            <h2>Reports Summary (10 Live Reports)</h2>
            <p>
                <strong>Active Orders:</strong> {{ $reportData['orderValueStats']['order_count'] }}
                &bull; <strong>Revenue:</strong> {{ number_format($reportData['orderValueStats']['total_revenue'], 2) }} BGN
                &bull; <strong>Avg Order Value:</strong> {{ number_format($reportData['orderValueStats']['average_order_value'], 2) }} BGN
                &bull; <strong>Min / Max:</strong> {{ number_format($reportData['orderValueStats']['min_order_value'], 2) }} / {{ number_format($reportData['orderValueStats']['max_order_value'], 2) }} BGN
            </p>

            <h3>1. Revenue by Category (Stored Procedure)</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Orders</th>
                        <th>Units Sold</th>
                        <th>Gross Revenue</th>
                        <th>Avg Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportData['revenueByCategory'] as $row): ?>
                        <tr>
                            <td>{{ $row['category_name'] }}</td>
                            <td>{{ $row['order_count'] }}</td>
                            <td>{{ $row['units_sold'] }}</td>
                            <td>{{ number_format((float) $row['gross_revenue'], 2) }}</td>
                            <td>{{ number_format((float) $row['avg_unit_price'], 2) }}</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h3 style="margin-top:24px;">2. Top Selling Products</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Orders</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportData['topProducts'] as $row): ?>
                        <tr>
                            <td>{{ $row['product_name'] }}</td>
                            <td>{{ $row['order_count'] }}</td>
                            <td>{{ $row['total_units_sold'] }}</td>
                            <td>{{ number_format((float) $row['total_revenue'], 2) }}</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h3 style="margin-top:24px;">3. Low Stock Inventory (&le; 20)</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Stock</th>
                        <th>Price</th>
                        <th>Categories</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportData['lowStock'] as $row): ?>
                        <tr>
                            <td>{{ $row['product_name'] }}</td>
                            <td>{{ $row['stock_qty'] }}</td>
                            <td>{{ number_format((float) $row['price'], 2) }} {{ $row['currency'] }}</td>
                            <td>{{ $row['categories'] }}</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="data-card">
            <h2>Products Catalog</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>#{{ $product->ProductID }}</td>
                            <td>{{ $product->ProductName }}</td>
                            <td>{{ number_format((float) $product->ProductPrice, 2) }} {{ $product->currency }}</td>
                            <td>{{ $product->stock_qty }}</td>
                            <td>{{ $product->is_archived ? 'Archived' : ($product->is_active ? 'Active' : 'Inactive') }}</td>
                            <td>
                                <?php if (auth()->user()->can('delete', $product)): ?>
                                    <?php if (! $product->is_archived): ?>
                                        <form action="{{ route('admin.products.archive', $product) }}" method="POST">
                                            <?= csrf_field() ?>
                                            <?= method_field('DELETE') ?>
                                            <button class="btn-primary" type="submit">Archive</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="pagination-wrap">
                {{ $products->links() }}
            </div>
        </section>
    </main>
@endsection
