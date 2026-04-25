<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar','ur']) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=hind-siliguri:400,500,600,700|inter:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800">
    <div class="min-h-screen flex flex-col">
        @auth
            @include('components.topbar')
        @endauth

        <div class="flex flex-1">
            @auth
                @include('components.sidebar')
            @endauth

            <main class="flex-1 p-6 lg:p-8">
                @if (session('status'))
                    <div class="mb-4 rounded-md bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
                {{ $slot ?? '' }}
            </main>
        </div>

        <footer class="border-t border-slate-200 bg-white px-6 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} {{ config('app.name') }} &mdash; {{ __('Built for Bangladesh') }}
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
