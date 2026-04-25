@php
    /** @var \App\Domains\Identity\Models\User|null $user */
    $user = auth()->user();
    $tenant = app(\App\Support\Tenancy\TenantContext::class)->tenant();
@endphp
<header class="bg-white border-b border-slate-200 px-6 py-3 flex items-center justify-between">
    <div class="flex items-center gap-3">
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-semibold">
            {{ strtoupper(substr($tenant?->name ?? 'SS', 0, 2)) }}
        </span>
        <div>
            <p class="text-sm font-semibold text-slate-900">{{ $tenant?->name ?? config('app.name') }}</p>
            <p class="text-xs text-slate-500">{{ $tenant?->subdomain ?? __('Central') }}</p>
        </div>
    </div>

    <div class="flex items-center gap-4">
        <a href="{{ url('/') }}" class="text-xs text-slate-500 hover:text-slate-800">{{ __('Home') }}</a>
        @if ($user)
            <span class="text-sm text-slate-700">{{ $user->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-xs text-rose-600 hover:underline">{{ __('Logout') }}</button>
            </form>
        @endif
    </div>
</header>
