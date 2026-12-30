<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'Discover fresh, flavorful food made with care at Food Chain Varnaship.')">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/footer.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-extra.css') }}">
    <title>@yield('title', 'Food Chain Varnaship')</title>
</head>
<body>
    @include('partials.header')

    <?php if (session('success')): ?>
        <div class="flash-banner flash-success" role="status">{{ session('success') }}</div>
    <?php endif; ?>

    <?php if (session('error')): ?>
        <div class="flash-banner flash-error" role="alert">{{ session('error') }}</div>
    <?php endif; ?>

    <?php if ($errors->any()): ?>
        <div class="flash-banner flash-error" role="alert">
            <?php foreach ($errors->all() as $error): ?>
                <div>{{ $error }}</div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    @yield('content')

    @include('partials.footer')
    @stack('scripts')
</body>
</html>
