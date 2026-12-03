@extends('layouts.app')

@section('title', 'Residents | Barangay Records')
@section('page-title', 'Resident')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff-resident.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/staff-resident.js') }}"></script>
@endpush

@section('content')
@endsection
