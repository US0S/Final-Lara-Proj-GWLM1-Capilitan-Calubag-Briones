@extends('layouts.app')

@section('title', 'Edit Activity Log | Barangay Records')
@section('page-title', 'Edit Activity Log')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-log.css') }}">
@endpush

@section('content')
    <section class="staff-heading">
        <div>
            <p class="staff-eyebrow">Activity history</p>
            <h2>Edit log entry #{{ $log->getKey() }}</h2>
        </div>
    </section>
    <form class="staff-form log-form" method="POST" action="{{ route('admin.logs.update', $log) }}">
        @csrf
        @method('PUT')
        @include('logs._form', ['submitLabel' => 'Save changes'])
    </form>
@endsection
