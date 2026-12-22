@extends('layouts.app')

@section('title', 'Edit account | Barangay Records')
@section('page-title', 'Staff')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-staff.css') }}?v={{ filemtime(public_path('css/admin-staff.css')) }}">
@endpush

@section('content')
    @can('isAdmin')
        <section class="staff-heading">
            <div>
                <p class="staff-eyebrow">Personnel registry</p>
                <h2>Edit account</h2>
                <p class="staff-subtitle">Update account details, access level, status, or password.</p>
            </div>
        </section>

        @if (session('error'))
            <p class="staff-alert staff-alert-error" role="alert">{{ session('error') }}</p>
        @endif

        <form class="staff-form" method="POST" action="{{ route('admin.staff.update', $staff) }}">
            @csrf
            @method('PUT')
            <div class="staff-form-section">
                <h3>Account details</h3>
                <div class="staff-form-grid">
                    <label>
                        <span>Full name <b aria-hidden="true">*</b></span>
                        <input type="text" name="name" value="{{ old('name', $staff->name) }}" autocomplete="name" required maxlength="255">
                        @error('name') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Email address <b aria-hidden="true">*</b></span>
                        <input type="email" name="email" value="{{ old('email', $staff->email) }}" autocomplete="email" required maxlength="255">
                        @error('email') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    @if ($staff->is(auth()->user()))
                        <div class="staff-field">
                            <span class="staff-field-label">Role</span>
                            <strong>Administrator</strong>
                            <input type="hidden" name="role" value="admin">
                        </div>
                        <div class="staff-field">
                            <span class="staff-field-label">Account status</span>
                            <strong>Active</strong>
                            <input type="hidden" name="is_active" value="1">
                        </div>
                        <p class="staff-form-note staff-field-wide">Your administrator role and active status cannot be changed here.</p>
                    @else
                        <label>
                            <span>Role <b aria-hidden="true">*</b></span>
                            <select name="role" required>
                                <option value="staff" @selected(old('role', $staff->role) === 'staff')>Staff</option>
                                <option value="admin" @selected(old('role', $staff->role) === 'admin')>Administrator</option>
                            </select>
                            @error('role') <small class="staff-field-error">{{ $message }}</small> @enderror
                        </label>
                        <label>
                            <span>Account status <b aria-hidden="true">*</b></span>
                            <select name="is_active" required>
                                <option value="1" @selected((string) old('is_active', (int) $staff->is_active) === '1')>Active</option>
                                <option value="0" @selected((string) old('is_active', (int) $staff->is_active) === '0')>Inactive</option>
                            </select>
                            @error('is_active') <small class="staff-field-error">{{ $message }}</small> @enderror
                        </label>
                    @endif
                </div>
            </div>
            <div class="staff-form-section">
                <h3>Reset password</h3>
                <p class="staff-form-note">Leave these fields blank to keep the current password.</p>
                <div class="staff-form-grid">
                    <label>
                        <span>New password</span>
                        <input type="password" name="password" autocomplete="new-password" minlength="8">
                        @error('password') <small class="staff-field-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Confirm new password</span>
                        <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8">
                    </label>
                </div>
            </div>
            <div class="staff-form-actions">
                <a class="staff-button staff-button-secondary" href="{{ route('admin.staff.index') }}">Cancel</a>
                <button class="staff-button staff-button-primary" type="submit">Save changes</button>
            </div>
        </form>
    @endcan
@endsection
