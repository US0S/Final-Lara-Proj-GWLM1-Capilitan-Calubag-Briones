@extends('layouts.app')

@section('title', 'Edit Resident | Barangay Bahaghari')
@section('page-title', 'Edit Resident')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/residents.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/residents.js') }}" defer></script>
@endpush

@section('content')
    <section class="resident-heading">
        <div>
            <p class="resident-eyebrow">{{ $resident->resident_code }}</p>
            <h2>Edit resident profile</h2>
            <p class="resident-subtitle">Update this record and save the verified changes.</p>
        </div>
        <a class="resident-button resident-button-secondary" href="{{ route('residents.show', $resident) }}">Cancel</a>
    </section>

    <form class="resident-form" method="POST" action="{{ route('residents.update', $resident) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('residents._form')
        <div class="resident-form-actions">
            <a class="resident-button resident-button-secondary" href="{{ route('residents.show', $resident) }}">Cancel</a>
            <button class="resident-button resident-button-primary" type="submit">Save changes</button>
        </div>
    </form>
@endsection
