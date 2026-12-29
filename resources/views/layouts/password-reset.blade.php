<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('app.name', 'Barangay Records') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/js/app.ts'])
    <style>
        html {
            background: #f1f5f9;
        }

        .password-reset-page {
            background: #f1f5f9;
        }
    </style>
</head>
<body class="password-reset-page flex min-h-screen flex-col items-center justify-start px-4 py-6 font-sans text-slate-900 antialiased">
    <main class="relative z-10 my-auto w-full max-w-lg">
        <section class="relative rounded-3xl border border-slate-200/80 bg-white px-6 py-8 shadow-xl shadow-slate-900/5 sm:px-10 sm:py-10">
            <a href="{{ route('login') }}" class="mx-auto mb-8 flex w-fit flex-col items-center gap-3 rounded-xl text-center focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-4">
                <img
                    src="{{ asset('images/barangay-bahaghari-logo.png') }}"
                    alt="Barangay Bahaghari official seal"
                    class="h-32 w-32 rounded-full border border-amber-300 bg-white object-contain p-1"
                >
                <span>
                    <span class="block text-lg font-semibold tracking-tight text-slate-900">Barangay Bahaghari</span>
                    <span class="mt-1 block text-sm text-slate-500">Records &amp; Issuance System</span>
                </span>
            </a>

            <header class="mb-7">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">@yield('title')</h1>
            </header>

            @if (session('status'))
                <div role="status" aria-live="polite" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" aria-live="assertive" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 text-red-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </section>

        <p class="relative z-10 mt-6 text-center text-xs text-slate-600">Secure account recovery for barangay personnel</p>
    </main>
</body>
</html>
