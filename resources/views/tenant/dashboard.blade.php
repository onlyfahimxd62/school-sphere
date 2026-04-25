@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">{{ __('Welcome back') }}</h1>
            <p class="text-sm text-slate-500">{{ $tenant->name }} &middot; {{ $tenant->subdomain }}</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Active Students') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($students) }}</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ __('Quota') }}: {{ number_format($quota['students']['used']) }} / {{ number_format($quota['students']['limit']) }}
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Employees') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($employees) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __("Today's Attendance") }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($todayAttendance) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Outstanding Fees (BDT)') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ number_format($dueFees, 2) }}</p>
        </div>
    </div>

    <div class="mt-8 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-base font-semibold text-slate-900">{{ __('Latest Notices') }}</h2>
        @if ($latestNotices->isEmpty())
            <p class="mt-3 text-sm text-slate-500">{{ __('No published notices yet.') }}</p>
        @else
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($latestNotices as $notice)
                    <li class="flex items-center justify-between py-2">
                        <span class="text-slate-800">{{ $notice->title }}</span>
                        <span class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($notice->published_at)->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
