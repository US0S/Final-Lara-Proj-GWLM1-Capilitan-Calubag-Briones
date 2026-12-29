
@extends('layouts.app')

@section('title', 'Register Household | Barangay Bahaghari')
@section('page-title', 'Register Household')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/households.css') }}">
@endpush

@section('content')

<section class="household-heading">
    <div>
        <p class="household-eyebrow">Household Management</p>
        <h2>Register New Household</h2>
        <p class="household-subtitle">
            Enter the household's address and assigned Purok.
        </p>
    </div>

    <a href="{{ route('households.index') }}"
       class="household-button household-button-secondary">
        Back to Registry
    </a>
</section>

<form method="POST"
      action="{{ route('households.store') }}"
      class="household-form">

    @csrf

    <div class="household-form-section">
        <h3>Household Information</h3>

        <div class="household-form-grid">

            <label>
                Household Code
                <input
                    type="text"
                    name="household_code"
                    value="{{ old('household_code') }}"
                    placeholder="Example: HH-0001"
                    maxlength="30"
                    required>
                @error('household_code')
                    <span class="household-field-error">{{ $message }}</span>
                @enderror
            </label>

            <label>
                Assigned Purok
                <select name="purok_id" required>
                    <option value="">Select Purok</option>

                    @foreach ($puroks as $purok)
                        <option value="{{ $purok->id }}"
                            @selected(old('purok_id') == $purok->id)>
                            {{ $purok->name }}
                        </option>
                    @endforeach
                </select>
                @error('purok_id')
                    <span class="household-field-error">{{ $message }}</span>
                @enderror
            </label>

            <label>
                House Number
                <input
                    type="text"
                    name="house_number"
                    value="{{ old('house_number') }}"
                    placeholder="Enter house number"
                    maxlength="30"
                    required>
                @error('house_number')
                    <span class="household-field-error">{{ $message }}</span>
                @enderror
            </label>

            <label>
                Street
                <input
                    type="text"
                    name="street"
                    value="{{ old('street') }}"
                    placeholder="Enter street name">
                @error('street')
                    <span class="household-field-error">{{ $message }}</span>
                @enderror
            </label>

        </div>
    </div>

    <div class="household-form-actions">
        <a href="{{ route('households.index') }}"
           class="household-button household-button-secondary">
            Cancel
        </a>

        <button type="submit"
                class="household-button household-button-primary">
            Register Household
        </button>
    </div>

</form>

@endsection
