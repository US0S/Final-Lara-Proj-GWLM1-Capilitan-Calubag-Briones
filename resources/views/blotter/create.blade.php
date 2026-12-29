
@extends('layouts.app')

@section('title', 'New Blotter Record | Barangay Bahaghari')
@section('page-title', 'New Blotter Record')

@push('styles')
    <link rel="stylesheet"
          href="{{ asset('css/blotter.css') }}?v={{ filemtime(public_path('css/blotter.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/blotter.js') }}" defer></script>
@endpush

@section('content')

    <section class="blotter-heading">

        <div>
            <p class="blotter-eyebrow">Barangay Records</p>

            <h2>Register Blotter Record</h2>

            <p class="blotter-subtitle">
                Record a new complaint or reported incident.
            </p>
        </div>

        <a href="{{ route('blotter.index') }}"
           class="blotter-button blotter-button-secondary">
            Back to Blotter Records
        </a>

    </section>

    <form method="POST"
          action="{{ route('blotter.store') }}"
          class="blotter-form">

        @include('blotter._form')

    </form>

@endsection
