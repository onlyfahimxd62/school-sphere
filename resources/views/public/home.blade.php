@extends('layouts.guest')

@section('content')
    <div class="text-center">
        <h1 class="text-2xl font-semibold text-slate-900">{{ __('Welcome to :name', ['name' => config('app.name')]) }}</h1>
        <p class="mt-2 text-sm text-slate-600">
            {{ __('Multi-school SaaS ERP for Bangladesh — admissions, attendance, exams, fees, payroll and more.') }}
        </p>

        <div class="mt-6 flex items-center justify-center gap-3">
            <a href="{{ route('login') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                {{ __('Sign in') }}
            </a>
            <a href="{{ route('password.request') }}" class="text-sm text-slate-600 hover:text-slate-900">
                {{ __('Forgot password?') }}
            </a>
        </div>
    </div>
@endsection
