
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Barangay Records'))</title>

    <link rel="stylesheet"
          href="{{ asset('css/layout.css') }}?v={{ filemtime(public_path('css/layout.css')) }}">

    @stack('styles')
</head>

<body>

    @php
        $isAdmin = auth()->user()->isAdmin();

        $navigation = $isAdmin
            ? [
                [
                    'label' => 'Dashboard',
                    'route' => 'dashboard',
                    'active' => 'dashboard',
                    'icon' => 'M3 3h7v7H3z M14 3h7v7h-7z M14 14h7v7h-7z M3 14h7v7H3z'
                ],

                [
                    'label' => 'Staff',
                    'route' => 'admin.staff.index',
                    'active' => 'admin.staff.*',
                    'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75'
                ],

                [
                    'label' => 'Resident',
                    'route' => 'residents.index',
                    'active' => 'residents.*',
                    'icon' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8'
                ],

                [
                    'label' => 'Households',
                    'route' => 'households.index',
                    'active' => 'households.*',
                    'icon' => 'M3 10.5 12 3l9 7.5 M5 9v12h14V9 M9 21v-7h6v7'
                ],

                [
                    'label' => 'Certificate Types',
                    'route' => 'certificate-types.index',
                    'active' => 'certificate-types.*',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Certificate Templates',
                    'route' => 'certificate-templates.index',
                    'active' => 'certificate-templates.*',
                    'icon' => 'M4 3h16v18H4z M8 7h8 M8 11h8 M8 15h5'
                ],

                [
                    'label' => 'Certificate Requests',
                    'route' => 'certificates.index',
                    'active' => 'certificates.index',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Issued Certificates',
                    'route' => 'certificates.issued.index',
                    'active' => 'certificates.issued.*',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Blotter',
                    'route' => 'blotter.index',
                    'active' => 'blotter.*',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Report',
                    'route' => 'admin.reports.index',
                    'active' => 'admin.reports.*',
                    'icon' => 'M3 3v18h18 M18 17V9 M13 17V5 M8 17v-3'
                ],

                [
                    'label' => 'Log',
                    'route' => 'admin.logs.index',
                    'active' => 'admin.logs.index',
                    'icon' => 'M8 6h13 M8 12h13 M8 18h13 M3 6h.01 M3 12h.01 M3 18h.01'
                ],

                [
                    'label' => 'Account Settings',
                    'route' => 'settings.edit',
                    'active' => 'settings.edit',
                    'icon' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 2.94-.08-.02a1.7 1.7 0 0 0-1.76.58l-.05.07h-3.4l-.05-.07a1.7 1.7 0 0 0-1.76-.58l-.08.02-1.7-2.94.06-.06A1.7 1.7 0 0 0 9.6 15l-.09-.03v-3.4l.09-.03a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-2.94.08.02a1.7 1.7 0 0 0 1.76.58l.05-.07h3.4l.05.07a1.7 1.7 0 0 0 1.76.58l.08-.02 1.7 2.94-.06.06A1.7 1.7 0 0 0 19.4 12l.09.03v3.4z'
                ],
            ]
            : [
                [
                    'label' => 'Dashboard',
                    'route' => 'dashboard',
                    'active' => 'dashboard',
                    'icon' => 'M3 3h7v7H3z M14 3h7v7h-7z M14 14h7v7h-7z M3 14h7v7H3z'
                ],

                [
                    'label' => 'Resident',
                    'route' => 'residents.index',
                    'active' => 'residents.*',
                    'icon' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8'
                ],

                [
                    'label' => 'Households',
                    'route' => 'households.index',
                    'active' => 'households.*',
                    'icon' => 'M3 10.5 12 3l9 7.5 M5 9v12h14V9 M9 21v-7h6v7'
                ],

                [
                    'label' => 'Certificate Types',
                    'route' => 'certificate-types.index',
                    'active' => 'certificate-types.*',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Certificate Requests',
                    'route' => 'certificates.index',
                    'active' => 'certificates.index',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Issued Certificates',
                    'route' => 'certificates.issued.index',
                    'active' => 'certificates.issued.*',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Blotter',
                    'route' => 'blotter.index',
                    'active' => 'blotter.*',
                    'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8'
                ],

                [
                    'label' => 'Report',
                    'route' => 'admin.reports.index',
                    'active' => 'admin.reports.*',
                    'icon' => 'M3 3v18h18 M18 17V9 M13 17V5 M8 17v-3'
                ],

                [
                    'label' => 'Account Settings',
                    'route' => 'settings.edit',
                    'active' => 'settings.edit',
                    'icon' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 2.94-.08-.02a1.7 1.7 0 0 0-1.76.58l-.05.07h-3.4l-.05-.07a1.7 1.7 0 0 0-1.76-.58l-.08.02-1.7-2.94.06-.06A1.7 1.7 0 0 0 9.6 15l-.09-.03v-3.4l.09-.03a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-2.94.08.02a1.7 1.7 0 0 0 1.76.58l.05-.07h3.4l.05.07a1.7 1.7 0 0 0 1.76.58l.08-.02 1.7 2.94-.06.06A1.7 1.7 0 0 0 19.4 12l.09.03v3.4z'
                ],
            ];

        $navigation = array_values(array_filter(
            $navigation,
            fn ($item) => \Illuminate\Support\Facades\Route::has($item['route'])
                && ($isAdmin || $item['route'] !== 'admin.logs.index'),
        ));

        $currentPage = collect($navigation)->first(
            fn ($item) => request()->routeIs($item['active']),
        );
        $manilaNow = now()->timezone('Asia/Manila');
    @endphp

    <div class="application-shell">

        <aside class="site-navigation"
               id="primary-navigation"
               aria-label="Primary navigation">

            <a class="brand"
               href="{{ Route::has('dashboard') ? route('dashboard') : route('home') }}">

                <span class="brand-seal-wrap">
                    <img
                        class="brand-seal"
                        src="{{ asset('images/barangay-bahaghari-logo.png') }}"
                        alt="Barangay Bahaghari official seal">
                </span>

                <span>
                    <strong>Barangay Bahaghari</strong>
                    <small>Records &amp; Issuance System</small>
                </span>

            </a>

            <p class="navigation-label">Workspace</p>

            <nav class="navigation"
                 id="page-navigation"
                 aria-label="Workspace navigation">

                @foreach ($navigation as $item)

                    @php($isActive = request()->routeIs($item['active']))

                    <a
                        class="navigation-link{{ $isActive ? ' is-active' : '' }}"
                        href="{{ route($item['route']) }}"
                        @if ($isActive) aria-current="page" @endif>

                        <svg
                            class="navigation-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true">

                            <path d="{{ $item['icon'] }}"></path>

                        </svg>

                        <span>{{ $item['label'] }}</span>

                    </a>

                @endforeach

                <form class="logout-form"
                      method="POST"
                      action="{{ route('logout') }}">

                    @csrf

                    <button class="navigation-link logout-button"
                            type="submit">

                        <svg
                            class="navigation-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true">

                            <path d="M10 17l5-5-5-5 M15 12H3 M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path>

                        </svg>

                        <span>Logout</span>

                    </button>

                </form>

            </nav>

        </aside>

        <div class="application-main">

            <header class="site-header">

                <button
                    class="navigation-toggle"
                    type="button"
                    aria-controls="primary-navigation"
                    aria-expanded="false"
                    aria-label="Toggle navigation">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        aria-hidden="true">

                        <path d="M4 6h16M4 12h16M4 18h16"></path>

                    </svg>

                </button>

                <div class="header-heading">
                    <h1 class="page-title">
                        @yield('page-title', $currentPage['label'] ?? 'Workspace')
                    </h1>
                </div>

                <span class="user-identity">

                    <span class="user-name">
                        {{ auth()->user()->name }}
                    </span>

                    <span class="user-role">
                        {{ $isAdmin ? 'Administrator' : 'Staff' }}
                    </span>

                </span>

            </header>

            <main class="workspace">
                @include('partials.flash-alerts')
                @yield('content')
            </main>

        </div>

    </div>

    @include('partials.delete-modal')

    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/global-ui.js') }}" defer></script>

    @stack('scripts')

</body>
</html>
