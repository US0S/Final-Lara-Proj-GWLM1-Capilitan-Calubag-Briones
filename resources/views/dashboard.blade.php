@extends('layouts.app')

@section('title', 'Dashboard | Barangay Bahaghari')
@section('page-title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/chart.umd.js') }}" defer></script>
    <script src="{{ asset('js/dashboard.js') }}" defer></script>
@endpush

@section('content')
    @php
        $charts = $metrics['charts'];
        $statusChart = $charts['statusBreakdown'];
        $chartData = [
            'residentsByPurok' => $charts['residentsByPurok'],
            'statusBreakdown' => $statusChart,
        ];
    @endphp

    <section class="dashboard-welcome">
        <div>
            <p class="dashboard-eyebrow">{{ $isAdmin ? 'Administrative overview' : 'Barangay operations overview' }}</p>
            <h2>{{ $isAdmin ? 'Welcome back, Administrator' : 'Welcome back, Staff' }}</h2>
            <p class="dashboard-summary">A clear view of resident records and day-to-day barangay services.</p>
        </div>
        <div class="dashboard-welcome-meta">
            <span>Official date</span>
            <time datetime="{{ now()->timezone('Asia/Manila')->toIso8601String() }}">
                {{ now()->timezone('Asia/Manila')->format('l, F j, Y') }}
            </time>
        </div>
        <nav class="dashboard-actions" aria-label="Dashboard quick actions">
            @if (Route::has('residents.create'))
                <a class="dashboard-action dashboard-action-primary" href="{{ route('residents.create') }}">Add Resident</a>
            @endif
            @can('admin-only')
                @if (Route::has('admin.staff.index'))
                    <a class="dashboard-action" href="{{ route('admin.staff.index') }}">Manage Staff</a>
                @endif
                @if (Route::has('admin.password-reset-requests.index'))
                    <a class="dashboard-action" href="{{ route('admin.password-reset-requests.index') }}">Reset Requests</a>
                @endif
            @endcan
        </nav>
    </section>

    <section class="dashboard-kpis" aria-label="Key performance indicators">
        @foreach ($metrics['kpis'] as $kpi)
            <article class="dashboard-kpi dashboard-kpi-{{ $kpi['tone'] }}">
                <p>{{ $kpi['label'] }}</p>
                <strong>{{ $kpi['display'] }}</strong>
                <span>{{ $kpi['note'] }}</span>
            </article>
        @endforeach
    </section>

    <div class="dashboard-chart-grid" data-dashboard-charts data-dashboard-script="{{ asset('js/dashboard.js') }}">
        <script type="application/json" data-dashboard-chart-data>@json($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
        <section class="dashboard-panel">
            <header class="dashboard-panel-header">
                <div>
                    <p class="dashboard-eyebrow">Community profile</p>
                    <h3>Residents by Purok</h3>
                </div>
                <span>{{ number_format($charts['residentsByPurok']['total']) }} residents</span>
            </header>
            <div class="dashboard-chart-area">
                <canvas data-dashboard-chart="purok" aria-label="Residents distributed by Purok" role="img"></canvas>
                <p class="dashboard-chart-empty" data-chart-empty hidden>No resident distribution is available yet.</p>
            </div>
        </section>

        <section class="dashboard-panel">
            <header class="dashboard-panel-header">
                <div>
                    <p class="dashboard-eyebrow">Service activity</p>
                    <h3>{{ $statusChart['title'] }}</h3>
                </div>
                <span>{{ number_format($statusChart['total']) }} records</span>
            </header>
            <div class="dashboard-chart-area">
                <canvas data-dashboard-chart="status" aria-label="{{ $statusChart['title'] }}" role="img"></canvas>
                <p class="dashboard-chart-empty" data-chart-empty hidden>No request or residency status data is available yet.</p>
            </div>
        </section>
    </div>

    @can('admin-only')
        <div class="dashboard-bottom-grid">
            <section class="dashboard-panel">
                <header class="dashboard-panel-header">
                    <div>
                        <p class="dashboard-eyebrow">Accountability</p>
                        <h3>Recent Activity Logs</h3>
                    </div>
                    @if (Route::has('admin.logs.index'))
                        <a class="dashboard-panel-link" href="{{ route('admin.logs.index') }}">View logs</a>
                    @endif
                </header>
                @if (count($metrics['recentActivity']) > 0)
                    <div class="dashboard-table-wrap">
                        <table class="dashboard-table">
                            <thead>
                                <tr><th>Activity</th><th>Recorded by</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($metrics['recentActivity'] as $activity)
                                    <tr>
                                        <td>
                                            <strong>{{ $activity['action'] }}</strong>
                                            <small>{{ $activity['description'] }}</small>
                                        </td>
                                        <td>{{ $activity['actor'] }}</td>
                                        <td class="dashboard-number">{{ $activity['date'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="dashboard-empty">No staff activity has been recorded yet.</p>
                @endif
            </section>

            <section class="dashboard-panel">
                <header class="dashboard-panel-header">
                    <div>
                        <p class="dashboard-eyebrow">Administrator review</p>
                        <h3>Pending Password Reset Requests</h3>
                    </div>
                    <strong class="dashboard-panel-count">{{ number_format(count($metrics['pendingResetRequests'])) }}<span> shown</span></strong>
                </header>
                @if (count($metrics['pendingResetRequests']) > 0)
                    <ul class="dashboard-request-list">
                        @foreach ($metrics['pendingResetRequests'] as $resetRequest)
                            <li>
                                <span>
                                    <strong>{{ $resetRequest['email'] }}</strong>
                                    <small>Awaiting review</small>
                                </span>
                                <time>{{ $resetRequest['requestedAt'] }}</time>
                            </li>
                        @endforeach
                    </ul>
                    @if (Route::has('admin.password-reset-requests.index'))
                        <a class="dashboard-panel-link dashboard-panel-footer-link" href="{{ route('admin.password-reset-requests.index') }}">Open reset request queue</a>
                    @endif
                @else
                    <p class="dashboard-empty">There are no password reset requests awaiting review.</p>
                @endif
            </section>
        </div>
    @else
        <div class="dashboard-bottom-grid">
            <section class="dashboard-panel">
                <header class="dashboard-panel-header">
                    <div>
                        <p class="dashboard-eyebrow">Latest records</p>
                        <h3>Recently Registered Residents</h3>
                    </div>
                    @if (Route::has('residents.index'))
                        <a class="dashboard-panel-link" href="{{ route('residents.index') }}">Open registry</a>
                    @endif
                </header>
                @if (count($metrics['recentResidents']) > 0)
                    <div class="dashboard-table-wrap">
                        <table class="dashboard-table">
                            <thead>
                                <tr><th>Resident</th><th>Record number</th><th>Added</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($metrics['recentResidents'] as $resident)
                                    <tr>
                                        <td>{{ $resident['name'] }}</td>
                                        <td class="dashboard-number">{{ $resident['code'] }}</td>
                                        <td class="dashboard-number">{{ $resident['date'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="dashboard-empty">No resident records have been added yet.</p>
                @endif
            </section>

            <section class="dashboard-panel">
                <header class="dashboard-panel-header">
                    <div>
                        <p class="dashboard-eyebrow">Service desk</p>
                        <h3>Request Status Overview</h3>
                    </div>
                </header>
                @if (count($statusChart['labels']) > 0)
                    <ul class="dashboard-status-list">
                        @foreach ($statusChart['labels'] as $index => $label)
                            <li>
                                <span>{{ $label }}</span>
                                <strong class="dashboard-number">{{ number_format($statusChart['values'][$index] ?? 0) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="dashboard-empty">No certificate or residency status data is available yet.</p>
                @endif
            </section>
        </div>
    @endcan
@endsection
