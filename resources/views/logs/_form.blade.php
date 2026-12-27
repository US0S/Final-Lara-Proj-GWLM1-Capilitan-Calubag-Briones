<div class="staff-form-section">
    <h3>Activity details</h3>
    <div class="staff-form-grid">
        <label class="staff-field">
            <span class="staff-field-label">Staff account <b>*</b></span>
            <select name="user_id" required>
                <option value="">Choose a staff account</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) old('user_id', $log->user_id) === (string) $user->id)>
                        {{ $user->name }} ({{ $user->email }})
                    </option>
                @endforeach
            </select>
            @error('user_id')<small class="staff-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="staff-field">
            <span class="staff-field-label">Action <b>*</b></span>
            <input name="action" value="{{ old('action', $log->action) }}" maxlength="40" required>
            @error('action')<small class="staff-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="staff-field">
            <span class="staff-field-label">Module <b>*</b></span>
            <input name="module" value="{{ old('module', $log->module) }}" maxlength="80" required>
            @error('module')<small class="staff-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="staff-field">
            <span class="staff-field-label">Outcome <b>*</b></span>
            <select name="status" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(old('status', $log->status ?? 'success') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            @error('status')<small class="staff-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="staff-field staff-field-wide">
            <span class="staff-field-label">Description <b>*</b></span>
            <textarea name="description" rows="4" maxlength="5000" required>{{ old('description', $log->description) }}</textarea>
            @error('description')<small class="staff-field-error">{{ $message }}</small>@enderror
        </label>
    </div>
</div>
<div class="staff-form-actions">
    <a class="staff-button staff-button-secondary" href="{{ route('admin.logs.index') }}">Cancel</a>
    <button class="staff-button staff-button-primary" type="submit">{{ $submitLabel }}</button>
</div>
