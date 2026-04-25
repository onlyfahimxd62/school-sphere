@extends('layouts.guest')

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Reset password') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Enter your email and we will send a reset link.') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" required
               class="block w-full rounded-md border-slate-300 shadow-sm">
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white">
            {{ __('Send reset link') }}
        </button>
    </form>
@endsection
