@extends('layouts.app')

@section('title', 'Food Chain Varnaship')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
@endpush

@section('content')
    <main>
        <section class="main-section">
            <div class="main-section-content">
                <p class="main-section-quote">Good food, good mood!</p>
                <h1 id="main-section-title">Enjoy the christmas holidays with us!</h1>
                <p class="main-section-description">
                    Fresh ingredients, comforting favorites, delicious meals available for dine-in, takeout, and delivery!
                </p>
                <a class="main-section-button" href="{{ route('menu') }}">Explore our menu</a>
            </div>
        </section>

        <section class="flavor-section" aria-labelledby="flavor-title">
            <div class="flavor-copy">
                <p class="section-quote">Made with care</p>
                <h2 id="flavor-title">Fresh from our kitchen to your table.</h2>
                <p>
                    At Food Chain Varnaship, every meal starts with ingredients we love
                    and a passion for bringing people together. From the first bite to
                    the last, we make room for bold flavors and feel-good moments.
                </p>
                <a class="text-link" href="{{ route('menu') }}">Find your new favorite <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="flavor-image-wrap">
                <img
                    class="flavor-image"
                    src="{{ asset('images/restaurant-logo.jpg') }}"
                    alt="Food Chain Varnaship restaurant logo"
                    loading="lazy"
                >
            </div>
        </section>
    </main>
@endsection
