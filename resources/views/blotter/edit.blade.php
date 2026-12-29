
@extends('layouts.app')

@section('title', 'Edit Blotter Record | Barangay Bahaghari')
@section('page-title', 'Edit Blotter Record')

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

            <h2>Edit Blotter Record</h2>

            <p class="blotter-subtitle">
                {{ $blotterRecord->blotter_number }}
            </p>
        </div>

        <a href="{{ route('blotter.show', $blotterRecord) }}"
           class="blotter-button blotter-button-secondary">
            Back to Record
        </a>

    </section>

    <form method="POST"
          action="{{ route('blotter.update', $blotterRecord) }}"
          class="blotter-form">

        @method('PUT')

        @include('blotter._form')

    </form>

@endsection
