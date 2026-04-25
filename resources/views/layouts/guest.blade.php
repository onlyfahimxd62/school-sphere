<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=hind-siliguri:400,500,600,700|inter:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-800">
    <div class="min-h-screen flex flex-col items-center justify-center p-6">
        <a href="{{ url('/') }}" class="mb-6 flex items-center gap-3 text-xl font-semibold text-slate-900">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white">SS</span>
            {{ config('app.name') }}
        </a>

        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            @yield('content')
            {{ $slot ?? '' }}
        </div>

        <p class="mt-6 text-xs text-slate-500">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </p>
    </div>
</body>
</html>
