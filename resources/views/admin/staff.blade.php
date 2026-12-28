@extends('layouts.app')

@section('title', 'Staff | Barangay Records')
@section('page-title', 'Staff')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}?v={{ filemtime(public_path('css/admin-staff.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-staff.js') }}?v={{ filemtime(public_path('js/admin-staff.js')) }}" defer></script>
@endpush

@section('content')
    @can('isAdmin')
        @if (session('success'))
            <p class="staff-alert staff-alert-success" role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="staff-alert staff-alert-error" role="alert">{{ session('error') }}</p>
        @endif

        <section class="staff-heading">
            <div>
                <p class="staff-eyebrow">Personnel registry</p>
                <h2>Staff Management</h2>
                <p class="staff-subtitle">Manage account access, responsibilities, and staff credentials.</p>
            </div>
            <a class="staff-button staff-button-primary" href="{{ route('admin.staff.create') }}">Add account</a>
        </section>

        <form class="staff-filters" method="GET" action="{{ route('admin.staff.index') }}" id="staff-filter-form">
            <label class="staff-search">
                <span>Search by name or email</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Enter a name or email address" data-staff-search>
            </label>
            <label>
                <span>Role</span>
                <select name="role" data-staff-filter>
                    <option value="">All roles</option>
                    <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Administrator</option>
                    <option value="staff" @selected(($filters['role'] ?? '') === 'staff')>Staff</option>
                </select>
            </label>
            <label>
                <span>Account status</span>
                <select name="status" data-staff-filter>
                    <option value="">All statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </label>
            <div class="staff-filter-actions">
                <button class="staff-button staff-button-secondary" type="submit">Apply filters</button>
                <a class="staff-clear" href="{{ route('admin.staff.index') }}">Clear</a>
            </div>
        </form>

        <section class="staff-ledger" aria-label="Barangay user accounts">
            <div class="staff-ledger-header">
                <h3>Registered accounts</h3>
                <span>{{ number_format($accounts->total()) }} records</span>
            </div>
            <div class="staff-table-scroll">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th scope="col">Account holder</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                            <th scope="col"><span class="staff-sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            <tr>
                                <td>
                                    <strong>{{ $account->name }}</strong>
                                    <small>{{ $account->email }}</small>
                                </td>
                                <td>{{ $account->isAdmin() ? 'Administrator' : 'Staff' }}</td>
                                <td>
                                    <span class="staff-status {{ $account->is_active ? 'staff-status-active' : 'staff-status-inactive' }}">
                                        {{ $account->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="staff-date">{{ $account->created_at?->copy()->timezone('Asia/Manila')->format('M j, Y') ?? '—' }}</td>
                                <td class="staff-actions">
                                    <a href="{{ route('admin.staff.edit', $account) }}">
                                        {{ $account->getKey() === $currentUserId ? 'Edit profile' : 'Edit' }}
                                    </a>
                                    @if ($account->getKey() !== $currentUserId)
                                        <button class="staff-delete-link" type="button" data-delete-trigger
                                            data-delete-url="{{ route('admin.staff.destroy', $account) }}"
                                            data-account-name="{{ $account->name }}">Delete</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="staff-empty" colspan="5">No accounts match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="staff-pagination">{{ $accounts->links() }}</div>
        </section>

        <dialog class="staff-delete-dialog" data-delete-dialog aria-labelledby="staff-delete-title">
            <form method="POST" action="" data-delete-form>
                @csrf
                @method('DELETE')
                <p class="staff-eyebrow">Account removal</p>
                <h2 id="staff-delete-title">Delete this account?</h2>
                <p>This will permanently remove <strong data-delete-name></strong> and revoke its access.</p>
                <div class="staff-dialog-actions">
                    <button class="staff-button staff-button-secondary" type="button" data-delete-cancel>Cancel</button>
                    <button class="staff-button staff-button-danger" type="submit">Delete account</button>
                </div>
            </form>
        </dialog>
    @endcan
@endsection
