@extends('layouts.app')

@section('title', 'Account Settings | Barangay Records')
@section('page-title', 'Account Settings')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/account-settings.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/account-settings.js') }}" defer></script>
@endpush

@section('content')
    @include('account-settings.form')
@endsection
