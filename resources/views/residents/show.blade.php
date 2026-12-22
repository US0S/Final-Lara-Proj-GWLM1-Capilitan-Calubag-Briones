@extends('layouts.app')

@section('title', 'Resident Profile | Barangay Bahaghari')
@section('page-title', 'Resident Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/residents.css') }}">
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
            <p class="resident-eyebrow">{{ $resident->resident_code }}</p>
            <h2>{{ $resident->first_name }} {{ $resident->middle_name }} {{ $resident->last_name }} {{ $resident->suffix }}</h2>
            <p class="resident-subtitle">Resident profile and household record.</p>
        </div>
        <div class="resident-heading-actions">
            <a class="resident-button resident-button-secondary" href="{{ route('residents.index') }}">Back to registry</a>
            <a class="resident-button resident-button-primary" href="{{ route('residents.edit', $resident) }}">Edit profile</a>
        </div>
    </section>

    <section class="resident-profile-card">
        <div class="resident-profile-summary">
            <img class="resident-profile-photo"
                 src="{{ $resident->photo_path ? asset('storage/'.$resident->photo_path) : asset('images/resident-placeholder.svg') }}"
                 alt="Resident portrait">
            <div>
                <span class="resident-status resident-status-{{ $resident->residency_status }}">{{ ucfirst($resident->residency_status) }}</span>
                <p>{{ $resident->resident_code }}</p>
                <p>{{ $resident->household?->purok?->name ?? 'Purok unavailable' }} · {{ $resident->household?->household_code }}</p>
            </div>
        </div>
        <dl class="resident-details">
            <div><dt>Birth date</dt><dd>{{ $resident->birth_date->format('F j, Y') }} ({{ $resident->birth_date->age }} years)</dd></div>
            <div><dt>Gender</dt><dd>{{ ucfirst($resident->sex) }}</dd></div>
            <div><dt>Birthplace</dt><dd>{{ $resident->birthplace ?: 'Not recorded' }}</dd></div>
            <div><dt>Civil status</dt><dd>{{ ucfirst($resident->civil_status) }}</dd></div>
            <div><dt>Citizenship</dt><dd>{{ $resident->citizenship }}</dd></div>
            <div><dt>Religion</dt><dd>{{ $resident->religion ?: 'Not recorded' }}</dd></div>
            <div><dt>Education</dt><dd>{{ $resident->educational_attainment ?: 'Not recorded' }}</dd></div>
            <div><dt>Occupation</dt><dd>{{ $resident->occupation ?: 'Not recorded' }}</dd></div>
            <div><dt>Sector</dt><dd>{{ $resident->sector ?: 'Not specified' }}</dd></div>
            <div><dt>Registered voter</dt><dd>{{ $resident->is_registered_voter ? 'Yes' : 'No' }}</dd></div>
            <div><dt>Profile status</dt><dd>{{ str_replace('_', ' ', ucfirst($resident->profile_status)) }}</dd></div>
            <div><dt>Household address</dt><dd>{{ $resident->household?->house_number }} {{ $resident->household?->street }}</dd></div>
        </dl>
    </section>

    @can('isAdmin')
        <form class="resident-delete-record" method="POST" action="{{ route('residents.destroy', $resident) }}" data-delete-form>
            @csrf
            @method('DELETE')
            <button class="resident-button resident-button-danger" type="submit">Delete resident record</button>
        </form>
    @endcan
@endsection
