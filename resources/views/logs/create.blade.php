@extends('layouts.app')

@section('title', 'Create Activity Log | Barangay Records')
@section('page-title', 'Create Activity Log')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-log.css') }}">
@endpush

@section('content')
    <section class="staff-heading">
        <div>
            <p class="staff-eyebrow">Activity history</p>
            <h2>Create log entry</h2>
        </div>
    </section>
    <form class="staff-form log-form" method="POST" action="{{ route('admin.logs.store') }}">
        @csrf
        @include('logs._form', ['submitLabel' => 'Create log entry'])
    </form>
@endsection
