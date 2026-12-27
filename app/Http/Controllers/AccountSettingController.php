<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountSettingController extends Controller
{
    public function edit(Request $request): View
    {
        $view = $request->user()->isAdmin()
            ? 'admin.account-settings'
            : 'staff.account-settings';

        return view($view);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
        ]);

        $emailChanged = $user->email !== $attributes['email'];
        $user->fill($attributes);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        AuditLogger::record($user, 'updated', 'account_settings', 'Updated account profile details.');

        return back()->with('success', 'Profile information updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attributes = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->password = $attributes['password'];
        $user->save();

        AuditLogger::record($user, 'updated', 'account_settings', 'Changed account password.');

        return back()->with('success', 'Password changed successfully.');
    }
}
