@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <p class="mb-5 text-sm leading-6 text-slate-600">Enter your email address and we will send a password reset link if the account is eligible.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <button class="w-full rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Send reset link</button>
        <p class="text-center text-sm"><a href="{{ route('login') }}" class="font-medium text-emerald-800 hover:underline">Back to sign in</a></p>
    </form>
@endsection
