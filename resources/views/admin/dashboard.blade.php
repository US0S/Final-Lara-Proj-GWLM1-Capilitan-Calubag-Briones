@extends('layouts.app')

@section('title', 'Dashboard | Barangay Records')
@section('page-title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-dashboard.js') }}"></script>
@endpush

@section('content')
@endsection
