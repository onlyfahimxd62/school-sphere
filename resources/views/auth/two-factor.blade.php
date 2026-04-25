@extends('layouts.guest')

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Two-factor authentication') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Enter the 6-digit code from your authenticator app, or one of your recovery codes.') }}</p>

    @if ($errors->any())
        <div class="mt-4 rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('2fa.verify') }}" class="mt-6 space-y-4">
        @csrf
        <input type="text" name="code" autofocus inputmode="numeric" pattern="[0-9]*" maxlength="20"
               class="block w-full rounded-md border-slate-300 text-center text-lg tracking-widest shadow-sm">
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            {{ __('Verify') }}
        </button>
    </form>
@endsection
