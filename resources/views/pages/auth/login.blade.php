@extends('layouts.app')

@section('title', 'Login & Register | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="page-shell">
        <div class="two-col-grid">
            <section class="data-card" aria-labelledby="login-heading">
                <p class="menu-eyebrow">Existing customer or staff</p>
                <h1 id="login-heading">Login</h1>
                <form action="{{ route('login.post') }}" method="POST" style="display:grid; gap:14px;">
                    <?= csrf_field() ?>
                    <div class="filter-field">
                        <label for="login-email">Email</label>
                        <input id="login-email" type="email" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="filter-field">
                        <label for="login-password">Password</label>
                        <input id="login-password" type="password" name="password" required>
                    </div>
                    <button class="btn-green" type="submit">Sign In</button>
                </form>

                <div style="margin-top:20px; font-size:0.88rem; color:#59636b;">
                    <strong>Demo accounts</strong> (password: <code>Password123!</code>):<br>
                    Customer: <code>customer@restaurant.local</code><br>
                    Manager: <code>manager@restaurant.local</code><br>
                    Admin: <code>admin@restaurant.local</code>
                </div>
            </section>

            <section class="data-card" aria-labelledby="register-heading">
                <p class="menu-eyebrow">New here?</p>
                <h2 id="register-heading">Create Customer Account</h2>
                <form action="{{ route('register.post') }}" method="POST" style="display:grid; gap:12px;">
                    <?= csrf_field() ?>
                    <div class="filter-field">
                        <label for="reg-first">First Name</label>
                        <input id="reg-first" type="text" name="first_name" value="{{ old('first_name') }}" required>
                    </div>
                    <div class="filter-field">
                        <label for="reg-last">Last Name</label>
                        <input id="reg-last" type="text" name="last_name" value="{{ old('last_name') }}" required>
                    </div>
                    <div class="filter-field">
                        <label for="reg-email">Email</label>
                        <input id="reg-email" type="email" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="filter-field">
                        <label for="reg-phone">Phone</label>
                        <input id="reg-phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="+359888123456" required>
                    </div>
                    <div class="filter-field">
                        <label for="reg-city">City</label>
                        <select id="reg-city" name="city_id">
                            <?php foreach ($cities as $city): ?>
                                <option value="{{ $city->CityID }}">{{ $city->CityName }}</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="reg-addr">Street Address</label>
                        <input id="reg-addr" type="text" name="address_name" value="{{ old('address_name') }}" placeholder="10 Vitosha Blvd">
                    </div>
                    <div class="filter-field">
                        <label for="reg-pass">Password</label>
                        <input id="reg-pass" type="password" name="password" required>
                    </div>
                    <div class="filter-field">
                        <label for="reg-pass-conf">Confirm Password</label>
                        <input id="reg-pass-conf" type="password" name="password_confirmation" required>
                    </div>
                    <button class="btn-primary" type="submit">Register</button>
                </form>
            </section>
        </div>
    </main>
@endsection
