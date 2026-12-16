<header class="site-header">
    <a class="menu-button" href="{{ route('menu') }}" aria-label="Open menu">
        <span class="menu-icon" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </span>
        Menu
    </a>

    <a class="contacts-link" href="{{ route('contacts') }}">Contacts</a>

    <a href="{{ route('home') }}" aria-label="Food Chain Varnaship Home">
        <img class="logo" src="{{ asset('images/restaurant-logo.jpg') }}" alt="Logo">
    </a>

    <form class="search-form" role="search" action="{{ route('menu') }}" method="GET">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search..." aria-label="Search">
        <button type="submit">Search</button>
    </form>

    <div class="header-actions">
        <?php if (auth()->check()): ?>
            <a class="header-user-link" href="{{ route('orders.index') }}">Orders</a>
            <?php if (auth()->user()->hasRole('admin', 'manager')): ?>
                <a class="header-user-link" href="{{ route('admin.dashboard') }}">Admin</a>
            <?php endif; ?>
            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                <?= csrf_field() ?>
                <button class="login-button" type="submit">Logout</button>
            </form>
        <?php else: ?>
            <a class="login-button" href="{{ route('login') }}">Login</a>
        <?php endif; ?>

        <?php
            $cartCount = 0;
            if (auth()->check()) {
                $activeCart = \App\Models\Cart::where('user_id', auth()->user()->UserID)
                    ->where('status', \App\Models\Cart::STATUS_ACTIVE)
                    ->withSum('items', 'quantity')
                    ->first();
                $cartCount = (int) ($activeCart?->items_sum_quantity ?? 0);
            }
        ?>
        <a class="cart-button" aria-label="View cart" href="{{ route('cart.index') }}">
            <img src="{{ asset('images/ShoppingCart.jpg') }}" alt="Cart">
            <?php if ($cartCount > 0): ?>
                <span class="cart-badge">{{ $cartCount }}</span>
            <?php endif; ?>
        </a>
    </div>
</header>
