@extends('layouts.guest')

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Choose a new password') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="email" name="email" value="{{ $email ?? old('email') }}" required
               class="block w-full rounded-md border-slate-300 shadow-sm">
        <input type="password" name="password" placeholder="{{ __('New password') }}" required minlength="8"
               class="block w-full rounded-md border-slate-300 shadow-sm">
        <input type="password" name="password_confirmation" placeholder="{{ __('Confirm password') }}" required
               class="block w-full rounded-md border-slate-300 shadow-sm">
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white">
            {{ __('Update password') }}
        </button>
    </form>
@endsection
