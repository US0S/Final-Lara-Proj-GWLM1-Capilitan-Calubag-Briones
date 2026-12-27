@extends('layouts.app')

@section('title', 'Activity Logs | Barangay Records')
@section('page-title', 'Activity Logs')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-log.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-log.js') }}" defer></script>
@endpush

@section('content')
    <section class="staff-heading">
        <div>
            <p class="staff-eyebrow">Accountability</p>
            <h2>Staff Activity Logs</h2>
            <p class="staff-subtitle">Review and record actions performed in the barangay system.</p>
        </div>
        <a class="staff-button staff-button-primary" href="{{ route('admin.logs.create') }}">Add log entry</a>
    </section>

    <form class="staff-filters log-filters" method="GET" action="{{ route('admin.logs.index') }}">
        <label class="staff-search">
            <span>Search staff, action, module, or details</span>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120"
                   placeholder="Search activity logs" data-log-search>
        </label>
        <label>
            <span>From</span>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" data-log-date-from>
        </label>
        <label>
            <span>To</span>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" data-log-date-to>
        </label>
        <label>
            <span>Outcome</span>
            <select name="status">
                <option value="">All outcomes</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <div class="staff-filter-actions">
            <button class="staff-button staff-button-secondary" type="submit">Filter</button>
            <a class="staff-clear" href="{{ route('admin.logs.index') }}">Clear</a>
        </div>
    </form>
    <p class="log-filter-empty" data-log-empty hidden>No activity rows match this search on the current page.</p>

    <section class="staff-ledger" aria-label="Staff activity log entries">
        <div class="staff-ledger-header">
            <h3>Activity history</h3>
            <span>{{ number_format($logs->total()) }} records</span>
        </div>
        <div class="staff-table-scroll">
            <table class="staff-table log-table">
                <thead>
                    <tr>
                        <th scope="col">Staff</th>
                        <th scope="col">Action</th>
                        <th scope="col">Module</th>
                        <th scope="col">Outcome</th>
                        <th scope="col">Date</th>
                        <th scope="col"><span class="staff-sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr data-log-row>
                            <td>{{ $log->user?->name ?? $log->actor?->name ?? 'Former account' }}</td>
                            <td>
                                <strong>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $log->action)) }}</strong>
                                <small>{{ $log->description }}</small>
                            </td>
                            <td>{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $log->module ?? $log->subject_type)) }}</td>
                            <td><span class="staff-status log-status-{{ $log->status }}">{{ ucfirst($log->status) }}</span></td>
                            <td class="staff-date">{{ $log->created_at?->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                            <td class="staff-actions">
                                <a href="{{ route('admin.logs.show', $log) }}">View</a>
                                <a href="{{ route('admin.logs.edit', $log) }}">Edit</a>
                                @if (auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('admin.logs.destroy', $log) }}"
                                          data-delete-confirm data-delete-label="activity log #{{ $log->getKey() }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="staff-delete-link" type="submit">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="staff-empty" colspan="6">No activity logs match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="staff-pagination">{{ $logs->links('partials.pagination') }}</div>
    </section>
@endsection
