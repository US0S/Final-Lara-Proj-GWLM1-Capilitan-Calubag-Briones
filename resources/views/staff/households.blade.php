@extends('layouts.app')

@section('title', 'Households | Barangay Records')
@section('page-title', 'Households')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff-households.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/staff-households.js') }}"></script>
@endpush

@section('content')
@endsection
