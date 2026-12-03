@extends('layouts.app')

@section('title', 'Logs | Barangay Records')
@section('page-title', 'Log')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-log.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-log.js') }}"></script>
@endpush

@section('content')
@endsection
