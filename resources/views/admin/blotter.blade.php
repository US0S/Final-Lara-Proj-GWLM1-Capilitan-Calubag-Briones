@extends('layouts.app')

@section('title', 'Blotter | Barangay Records')
@section('page-title', 'Blotter')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-blotter.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-blotter.js') }}"></script>
@endpush

@section('content')
@endsection
