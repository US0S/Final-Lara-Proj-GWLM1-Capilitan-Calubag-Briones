<section class="account-heading">
    <div>
        <p class="account-eyebrow">Account</p>
        <h2>Account Settings</h2>
        <p class="account-subtitle">Update your profile and keep your password secure.</p>
    </div>
</section>

<section class="account-card">
    <div class="account-section-heading">
        <h3>Profile information</h3>
        <p>Change the name and email address shown on your account.</p>
    </div>
    <form method="POST" action="{{ route('account-settings.profile.update') }}" class="account-form">
        @csrf
        @method('PATCH')
        <label class="account-field">
            <span>Name</span>
            <input name="name" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" maxlength="255" required>
            @error('name')<small class="account-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="account-field">
            <span>Email</span>
            <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" maxlength="255" required>
            @error('email')<small class="account-field-error">{{ $message }}</small>@enderror
        </label>
        <div class="account-actions">
            <button class="account-button" type="submit">Save profile</button>
        </div>
    </form>
</section>

<section class="account-card">
    <div class="account-section-heading">
        <h3>Change password</h3>
        <p>Enter your current password before choosing a new one.</p>
    </div>
    <form method="POST" action="{{ route('account-settings.password.update') }}" class="account-form" data-password-form>
        @csrf
        @method('PUT')
        @foreach ([
            'current_password' => ['Current password', 'current-password', false],
            'password' => ['New password', 'new-password', true],
            'password_confirmation' => ['Confirm new password', 'new-password', true],
        ] as $field => [$label, $autocomplete, $toggle])
            <label class="account-field">
                <span>{{ $label }}</span>
                <span class="account-password-wrap">
                    <input type="password" id="account-{{ $field }}" name="{{ $field }}" autocomplete="{{ $autocomplete }}"
                           @if ($toggle) data-password-target="{{ $field }}" @endif required>
                    <button class="account-password-toggle" type="button" data-password-toggle="account-{{ $field }}" aria-label="Show {{ strtolower($label) }}">Show</button>
                </span>
                @error($field)<small class="account-field-error">{{ $message }}</small>@enderror
            </label>
        @endforeach
        <p class="account-password-match" data-password-match aria-live="polite"></p>
        <div class="account-actions">
            <button class="account-button" type="submit">Change password</button>
        </div>
    </form>
</section>
