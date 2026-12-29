@extends('layouts.app')

@section('title', 'Residents | Barangay Records')
@section('page-title', 'Resident')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-resident.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-resident.js') }}"></script>
@endpush

@section('content')
@endsection
