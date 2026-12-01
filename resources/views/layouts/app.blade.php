<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) · ITSA</title>
    <meta name="theme-color" content="#102b40">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" href="{{ asset('images/logo-itsa2.png') }}">
    <link rel="stylesheet" href="{{ asset('css/itsa.css') }}">
    @stack('styles')
</head>
<body class="app-body">
<div class="app-shell">
    @include('layouts.sidebar')
    <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup navigasi"></button>
    <main class="main-area">
        @include('layouts.topbar')
        <div class="page-wrap">
            @include('partials.flash')
            @yield('content')
        </div>
        <footer class="app-footer">© {{ date('Y') }} ITSA · Sistem Kegiatan</footer>
    </main>
</div>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
<script src="{{ asset('js/itsa.js') }}" defer></script>
@stack('scripts')
</body>
</html>
