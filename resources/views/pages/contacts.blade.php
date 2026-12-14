@extends('layouts.app')

@section('title', 'Contacts | Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
@endpush

@section('content')
    <main class="item-main">
        <section class="item-detail-card" aria-labelledby="contacts-title">
            <div class="item-detail-image">
                <img src="{{ asset('images/restaurant-logo.jpg') }}" alt="Food Chain Varnaship">
            </div>
            <div class="item-detail-copy">
                <p class="menu-eyebrow">Get in touch</p>
                <h1 id="contacts-title">Contacts</h1>
                <p><strong>Phone:</strong> 0888888888</p>
                <p><strong>Email:</strong> orders@restaurant.local</p>
                <p><strong>Delivery cities:</strong> Sofia, Plovdiv, Varna, Burgas, Ruse, Stara Zagora</p>
                <a class="item-back-link" href="{{ route('menu') }}">Explore our menu</a>
            </div>
        </section>
    </main>
@endsection
