
@extends('layouts.app')

@section('title', 'Household Registry | Barangay Bahaghari')
@section('page-title', 'Household Registry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/households.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/households.js') }}" defer></script>
@endpush

@section('content')

    @if (session('success'))
        <p class="household-alert household-alert-success" role="status">
            {{ session('success') }}
        </p>
    @endif

    @if (session('error'))
        <p class="household-alert household-alert-error" role="alert">
            {{ session('error') }}
        </p>
    @endif

    <section class="household-heading">
        <div>
            <p class="household-eyebrow">Barangay records</p>
            <h2>Household Registry</h2>
            <p class="household-subtitle">
                Manage household information, assigned Puroks, and registered members.
            </p>
        </div>

        <a href="{{ route('households.create') }}"
           class="household-button household-button-primary">
            + Register Household
        </a>
    </section>

    <form method="GET"
          action="{{ route('households.index') }}"
          class="household-filters"
          id="household-filter-form">

        <label class="household-search">
            <span>Search household</span>
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search code, house number, street, or household head">
        </label>

        <label>
            <span>Purok</span>
            <select name="purok_id">
                <option value="">All Puroks</option>

                @foreach ($puroks as $purok)
                    <option value="{{ $purok->id }}"
                        @selected(($filters['purok_id'] ?? '') == $purok->id)>
                        {{ $purok->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <div class="household-filter-actions">
            <button type="submit" class="household-button household-button-secondary">
                Apply Filters
            </button>

            <a href="{{ route('households.index') }}" class="household-clear">
                Clear
            </a>
        </div>
    </form>

    <section class="household-ledger">

        <div class="household-ledger-header">
            <div>
                <h3>Registered Households</h3>
                <p>Household records and their corresponding members.</p>
            </div>

            <span>{{ number_format($households->total()) }} records</span>
        </div>

        <div class="household-table-scroll">
            <table class="household-table">
                <thead>
                    <tr>
                        <th>Household Code</th>
                        <th>House Number / Street</th>
                        <th>Purok</th>
                        <th>Household Head</th>
                        <th>Members</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($households as $household)
                        <tr>
                            <td>
                                <strong>{{ $household->household_code }}</strong>
                            </td>

                            <td>
                                {{ $household->house_number }}
                                <small>{{ $household->street ?? 'No street specified' }}</small>
                            </td>

                            <td>
                                {{ $household->purok?->name ?? 'Unavailable' }}
                            </td>

                            <td>
                                @if ($household->headResident)
                                    {{ $household->headResident->first_name }}
                                    {{ $household->headResident->last_name }}
                                @else
                                    <span class="household-muted">Not assigned</span>
                                @endif
                            </td>

                            <td>
                                <span class="household-member-count">
                                    {{ $household->residents_count }}
                                </span>
                            </td>

                            <td class="household-actions">
                                <a href="{{ route('households.show', $household) }}">
                                    View
                                </a>

                                <a href="{{ route('households.edit', $household) }}">
                                    Edit
                                </a>

                                @can('isAdmin')
                                    <form
                                        method="POST"
                                        action="{{ route('households.destroy', $household) }}"
                                        data-delete-form>
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="household-delete-link">
                                            Delete
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="household-empty">
                                No household records match your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="household-pagination">
            {{ $households->links() }}
        </div>

    </section>

@endsection
