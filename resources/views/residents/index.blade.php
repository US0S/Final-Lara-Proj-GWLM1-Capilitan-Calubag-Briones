@extends('layouts.app')

@section('title', 'Resident Registry | Barangay Bahaghari')
@section('page-title', 'Resident Registry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/residents.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/residents.js') }}" defer></script>
@endpush

@section('content')
    @if (session('success'))
        <p class="resident-alert resident-alert-success" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="resident-alert resident-alert-error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="resident-heading">
        <div>
            <p class="resident-eyebrow">Barangay records</p>
            <h2>Resident Registry</h2>
            <p class="resident-subtitle">Search, review, and maintain verified resident profiles.</p>
        </div>
        <a class="resident-button resident-button-primary" href="{{ route('residents.create') }}">Register resident</a>
    </section>

    <form class="resident-filters" method="GET" action="{{ route('residents.index') }}" id="resident-filter-form">
        <label class="resident-search">
            <span>Search resident, code, household, or Purok</span>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Enter a name or record number">
        </label>
        <label>
            <span>Purok</span>
            <select name="purok_id">
                <option value="">All Puroks</option>
                @foreach ($puroks as $purok)
                    <option value="{{ $purok['id'] }}" @selected(($filters['purok_id'] ?? '') == $purok['id'])>{{ $purok['name'] }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Gender</span>
            <select name="sex">
                <option value="">All</option>
                @foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sex'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Residency</span>
            <select name="residency_status">
                <option value="">All statuses</option>
                @foreach (['active' => 'Active', 'transferred' => 'Transferred', 'deceased' => 'Deceased'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['residency_status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Voter</span>
            <select name="is_registered_voter">
                <option value="">All</option>
                <option value="1" @selected(($filters['is_registered_voter'] ?? '') === '1')>Registered</option>
                <option value="0" @selected(($filters['is_registered_voter'] ?? '') === '0')>Not registered</option>
            </select>
        </label>
        <details class="resident-more-filters">
            <summary>More filters</summary>
            <div class="resident-more-filter-grid">
                <label>
                    <span>Civil status</span>
                    <select name="civil_status">
                        <option value="">All</option>
                        @foreach (['single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'divorced' => 'Divorced', 'separated' => 'Separated'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['civil_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Profile status</span>
                    <select name="profile_status">
                        <option value="">All</option>
                        @foreach (['active' => 'Complete', 'incomplete' => 'Incomplete', 'under_review' => 'Under review'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['profile_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Citizenship</span>
                    <input name="citizenship" value="{{ $filters['citizenship'] ?? '' }}">
                </label>
                <label>
                    <span>Religion</span>
                    <input name="religion" value="{{ $filters['religion'] ?? '' }}">
                </label>
                <label>
                    <span>Education</span>
                    <select name="educational_attainment">
                        <option value="">All</option>
                        @foreach (['No formal education', 'Elementary', 'High School', 'Senior High School', 'Vocational', 'College', 'Postgraduate'] as $education)
                            <option value="{{ $education }}" @selected(($filters['educational_attainment'] ?? '') === $education)>{{ $education }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Occupation</span>
                    <input name="occupation" value="{{ $filters['occupation'] ?? '' }}">
                </label>
                <label>
                    <span>Minimum age</span>
                    <input type="number" name="age_min" min="0" max="120" value="{{ $filters['age_min'] ?? '' }}">
                </label>
                <label>
                    <span>Maximum age</span>
                    <input type="number" name="age_max" min="0" max="120" value="{{ $filters['age_max'] ?? '' }}">
                </label>
            </div>
        </details>
        <div class="resident-filter-actions">
            <button class="resident-button resident-button-secondary" type="submit">Apply filters</button>
            <a class="resident-clear" href="{{ route('residents.index') }}">Clear</a>
        </div>
    </form>

    <section class="resident-ledger" aria-label="Resident records">
        <div class="resident-ledger-header">
            <h3>Registered residents</h3>
            <span>{{ number_format($residents->total()) }} records</span>
        </div>
        <div class="resident-table-scroll">
            <table class="resident-table">
                <thead>
                    <tr>
                        <th scope="col">Resident</th>
                        <th scope="col">Household / Purok</th>
                        <th scope="col">Gender</th>
                        <th scope="col">Age</th>
                        <th scope="col">Residency</th>
                        <th scope="col">Voter</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($residents as $resident)
                        <tr>
                            <td>
                                <div class="resident-identity">
                                    @if ($resident->photo_path)
                                        <img class="resident-avatar" src="{{ asset('storage/'.$resident->photo_path) }}" alt="">
                                    @else
                                        <span class="resident-avatar resident-avatar-fallback" aria-hidden="true">{{ mb_substr($resident->first_name, 0, 1).mb_substr($resident->last_name, 0, 1) }}</span>
                                    @endif
                                    <span>
                                        <a class="resident-name" href="{{ route('residents.show', $resident) }}">{{ $resident->last_name }}, {{ $resident->first_name }} {{ $resident->middle_name }} {{ $resident->suffix }}</a>
                                        <small>{{ $resident->resident_code }}</small>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <strong>{{ $resident->household?->household_code }}</strong>
                                <small>{{ $resident->household?->purok?->name ?? 'Purok unavailable' }}</small>
                            </td>
                            <td>{{ ucfirst($resident->sex) }}</td>
                            <td>{{ $resident->birth_date->age }}</td>
                            <td><span class="resident-status resident-status-{{ $resident->residency_status }}">{{ ucfirst($resident->residency_status) }}</span></td>
                            <td>{{ $resident->is_registered_voter ? 'Yes' : 'No' }}</td>
                            <td class="resident-actions">
                                <a href="{{ route('residents.edit', $resident) }}">Edit</a>
                                @can('isAdmin')
                                    <form method="POST" action="{{ route('residents.destroy', $resident) }}" data-delete-form>
                                        @csrf
                                        @method('DELETE')
                                        <button class="resident-delete-link" type="submit">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td class="resident-empty" colspan="7">No resident records match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="resident-pagination">{{ $residents->links() }}</div>
    </section>
@endsection
