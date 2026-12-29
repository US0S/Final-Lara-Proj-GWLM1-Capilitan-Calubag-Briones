@extends('layouts.app')

@section('title', 'Register Resident | Barangay Bahaghari')
@section('page-title', 'Register Resident')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/residents.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/residents.js') }}" defer></script>
@endpush

@section('content')
    <section class="resident-heading">
        <div>
            <p class="resident-eyebrow">Resident registry</p>
            <h2>New resident profile</h2>
            <p class="resident-subtitle">Complete the required fields and verify household details before saving.</p>
        </div>
        <a class="resident-button resident-button-secondary" href="{{ route('residents.index') }}">Back to registry</a>
    </section>

    @if ($households->isEmpty())
        <p class="resident-alert resident-alert-error" role="alert">No households are available yet. Add household records before registering a resident.</p>
    @endif

    <form class="resident-form" method="POST" action="{{ route('residents.store') }}" enctype="multipart/form-data">
        @csrf
        @include('residents._form')
        <div class="resident-form-actions">
            <a class="resident-button resident-button-secondary" href="{{ route('residents.index') }}">Cancel</a>
            <button class="resident-button resident-button-primary" type="submit" @disabled($households->isEmpty())>Save resident</button>
        </div>
    </form>
@endsection
