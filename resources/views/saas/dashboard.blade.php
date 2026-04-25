@extends('layouts.app')

@section('content')
    <h1 class="text-2xl font-semibold text-slate-900">{{ __('Platform Dashboard') }}</h1>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Active Tenants') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $tenantStats['active'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Trialing') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $tenantStats['trialing'] ?? 0 }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Monthly Recurring (BDT)') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($mrr, 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Open Support Tickets') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $openSupport }}</p>
        </div>
    </div>

    <div class="mt-8 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-base font-semibold text-slate-900">{{ __('Latest Tenants') }}</h2>
        <table class="mt-3 w-full text-sm">
            <thead class="text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="py-2">{{ __('Name') }}</th>
                    <th>{{ __('Subdomain') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Created') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($latestTenants as $tenant)
                    <tr>
                        <td class="py-2">{{ $tenant->name }}</td>
                        <td>{{ $tenant->subdomain }}</td>
                        <td><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs">{{ $tenant->status }}</span></td>
                        <td>{{ \Carbon\Carbon::parse($tenant->created_at)->diffForHumans() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
