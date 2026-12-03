@extends('layouts.app')

@section('title', 'Staff | Barangay Records')
@section('page-title', 'Staff')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-staff.js') }}"></script>
@endpush

@section('content')
@endsection
