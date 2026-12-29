
@extends('layouts.app')

@section('title', 'Edit Household | Barangay Bahaghari')
@section('page-title', 'Edit Household')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/households.css') }}">
@endpush

@section('content')

<section class="household-heading">
    <div>
        <p class="household-eyebrow">Household Management</p>
        <h2>Edit Household Record</h2>
        <p class="household-subtitle">
            Update the household's address, assigned Purok,
            and household head.
        </p>
    </div>

    <a href="{{ route('households.index') }}"
       class="household-button household-button-secondary">
        Back to Registry
    </a>
</section>

<form method="POST"
      action="{{ route('households.update', $household) }}"
      class="household-form">

    @csrf
    @method('PUT')

    <div class="household-form-section">
        <h3>Household Information</h3>

        <div class="household-form-grid">

            <label>
                Household Code
                <input
                    type="text"
                    name="household_code"
                    value="{{ old('household_code', $household->household_code) }}"
                    maxlength="30"
                    required>

                @error('household_code')
                    <span class="household-field-error">
                        {{ $message }}
                    </span>
                @enderror
            </label>

            <label>
                Assigned Purok

                <select name="purok_id" required>
                    <option value="">Select Purok</option>

                    @foreach ($puroks as $purok)
                        <option value="{{ $purok->id }}"
                            @selected(old('purok_id', $household->purok_id) == $purok->id)>
                            {{ $purok->name }}
                        </option>
                    @endforeach
                </select>

                @error('purok_id')
                    <span class="household-field-error">
                        {{ $message }}
                    </span>
                @enderror
            </label>

            <label>
                House Number

                <input
                    type="text"
                    name="house_number"
                    value="{{ old('house_number', $household->house_number) }}"
                    maxlength="30"
                    required>

                @error('house_number')
                    <span class="household-field-error">
                        {{ $message }}
                    </span>
                @enderror
            </label>

            <label>
                Street

                <input
                    type="text"
                    name="street"
                    maxlength="255"
                    value="{{ old('street', $household->street) }}">

                @error('street')
                    <span class="household-field-error">
                        {{ $message }}
                    </span>
                @enderror
            </label>

            <label class="household-field-wide">
                Household Head

                <select name="head_resident_id">

                    <option value=""
                        @selected(!old('head_resident_id', $household->head_resident_id))>
                        No household head assigned
                    </option>

                    @foreach ($household->residents->sortBy('last_name') as $resident)

                        @php
                            $fullName = trim(implode(' ', array_filter([
                                $resident->first_name,
                                $resident->middle_name,
                                $resident->last_name,
                                $resident->suffix,
                            ])));
                        @endphp

                        <option value="{{ $resident->id }}"
                            @selected(
                                old(
                                    'head_resident_id',
                                    $household->head_resident_id
                                ) == $resident->id
                            )>
                            {{ $fullName }}
                            - {{ $resident->resident_code ?? 'No resident code' }}
                        </option>

                    @endforeach

                </select>

                @if ($household->residents->isEmpty())
                    <span class="household-muted">
                        No residents are registered in this household.
                        Register a household member before assigning
                        a household head.
                    </span>
                @else
                    <span class="household-muted">
                        Only registered members of this household
                        can be selected as its household head.
                    </span>
                @endif

                @error('head_resident_id')
                    <span class="household-field-error">
                        {{ $message }}
                    </span>
                @enderror

            </label>

        </div>
    </div>

    <div class="household-form-actions">

        <a href="{{ route('households.show', $household) }}"
           class="household-button household-button-secondary">
            Cancel
        </a>

        <button type="submit"
                class="household-button household-button-primary">
            Save Changes
        </button>

    </div>

</form>

@endsection
