@extends('layouts.app')

@section('title', 'Account Settings | Barangay Records')
@section('page-title', 'Account Settings')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/staff-account-settings.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/staff-account-settings.js') }}"></script>
@endpush

@section('content')
@endsection
