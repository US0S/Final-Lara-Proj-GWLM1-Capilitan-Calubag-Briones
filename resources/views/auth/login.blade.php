@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
            @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-700"> Remember me</label>
            @if ($canResetPassword)
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-emerald-800 hover:underline">Forgot password?</a>
            @endif
        </div>
        <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Sign in</button>
        @if (Route::has('register'))
            <p class="text-center text-sm text-slate-600">New to the system? <a href="{{ route('register') }}" class="font-medium text-emerald-800 hover:underline">Create a staff account</a></p>
        @endif
    </form>
@endsection
