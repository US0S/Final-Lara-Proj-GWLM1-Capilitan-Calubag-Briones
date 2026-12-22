@extends('layouts.app')

@section('title', 'Add account | Barangay Records')
@section('page-title', 'Staff')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}?v={{ filemtime(public_path('css/admin-staff.css')) }}">
@endpush

@section('content')
    @can('isAdmin')
        <section class="staff-heading">
            <div>
                <p class="staff-eyebrow">Personnel registry</p>
                <h2>Add account</h2>
                <p class="staff-subtitle">Create an administrator or staff login for the barangay system.</p>
            </div>
        </section>

        @if (session('error'))
            <p class="staff-alert staff-alert-error" role="alert">{{ session('error') }}</p>
        @endif

        <form class="staff-form" method="POST" action="{{ route('admin.staff.store') }}">
            @csrf
            <div class="staff-form-section">
                <h3>Account details</h3>
                <div class="staff-form-grid">
                    <label>
                        <span>Full name <b aria-hidden="true">*</b></span>
                        <input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255">
                        @error('name') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Email address <b aria-hidden="true">*</b></span>
                        <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
                        @error('email') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Role <b aria-hidden="true">*</b></span>
                        <select name="role" required>
                            <option value="staff" @selected(old('role', 'staff') === 'staff')>Staff</option>
                            <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                        </select>
                        @error('role') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    <p class="staff-form-note">New accounts are active by default. You can change account status after creation.</p>
                </div>
            </div>
            <div class="staff-form-section">
                <h3>Initial password</h3>
                <div class="staff-form-grid">
                    <label>
                        <span>Password <b aria-hidden="true">*</b></span>
                        <input type="password" name="password" autocomplete="new-password" required minlength="8">
                        @error('password') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Confirm password <b aria-hidden="true">*</b></span>
                        <input type="password" name="password_confirmation" autocomplete="new-password" required minlength="8">
                    </label>
                </div>
            </div>
            <div class="staff-form-actions">
                <a class="staff-button staff-button-secondary" href="{{ route('admin.staff.index') }}">Cancel</a>
                <button class="staff-button staff-button-primary" type="submit">Create account</button>
            </div>
        </form>
    @endcan
@endsection
