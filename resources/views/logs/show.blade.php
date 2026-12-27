@extends('layouts.app')

@section('title', 'Activity Log | Barangay Records')
@section('page-title', 'Activity Log')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-log.css') }}">
@endpush

@section('content')
    <section class="staff-heading">
        <div>
            <p class="staff-eyebrow">Activity history</p>
            <h2>Log entry #{{ $log->getKey() }}</h2>
        </div>
        <a class="staff-button staff-button-primary" href="{{ route('admin.logs.edit', $log) }}">Edit entry</a>
    </section>
    <dl class="log-details">
        <div><dt>Staff account</dt><dd>{{ $log->user?->name ?? $log->actor?->name ?? 'Former account' }}</dd></div>
        <div><dt>Action</dt><dd>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $log->action)) }}</dd></div>
        <div><dt>Module</dt><dd>{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $log->module ?? $log->subject_type)) }}</dd></div>
        <div><dt>Outcome</dt><dd>{{ ucfirst($log->status) }}</dd></div>
        <div><dt>Date</dt><dd>{{ $log->created_at?->timezone('Asia/Manila')->format('M j, Y g:i A') }}</dd></div>
        <div class="log-details-wide"><dt>Description</dt><dd>{{ $log->description }}</dd></div>
    </dl>
    <a class="staff-button staff-button-secondary" href="{{ route('admin.logs.index') }}">Back to logs</a>
@endsection
