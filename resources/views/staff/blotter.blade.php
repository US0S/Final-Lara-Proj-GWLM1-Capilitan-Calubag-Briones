@extends('layouts.app')

@section('title', 'Blotter | Barangay Records')
@section('page-title', 'Blotter')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff-blotter.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/staff-blotter.js') }}"></script>
@endpush

@section('content')
@endsection
