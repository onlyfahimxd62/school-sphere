@extends('layouts.guest')

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Sign in to your account') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Use your school email and password.') }}</p>

    @if ($errors->any())
        <div class="mt-4 rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <label class="block">
            <span class="text-xs font-medium text-slate-700">{{ __('Email') }}</span>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </label>

        <label class="block">
            <span class="text-xs font-medium text-slate-700">{{ __('Password') }}</span>
            <input type="password" name="password" required
                   class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </label>

        <label class="flex items-center gap-2 text-xs text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            {{ __('Remember me') }}
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            {{ __('Sign in') }}
        </button>
    </form>

    <div class="mt-4 text-center">
        <a href="{{ route('password.request') }}" class="text-xs text-slate-500 hover:text-slate-800">
            {{ __('Forgot your password?') }}
        </a>
    </div>
@endsection
