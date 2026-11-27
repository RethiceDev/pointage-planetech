<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pointage')</title>
    {{-- Dev/démo : Tailwind CDN. En production, compile Tailwind avec Vite. --}}
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="@yield('body-class', 'bg-slate-100 text-slate-800') min-h-screen">
    @yield('content')
    <script src="{{ asset('js/app-helpers.js') }}"></script>
    @stack('scripts')
</body>
</html>
