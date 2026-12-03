@extends('layouts.app')

@section('title', 'Reports | Barangay Records')
@section('page-title', 'Report')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-report.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-report.js') }}"></script>
@endpush

@section('content')
@endsection
