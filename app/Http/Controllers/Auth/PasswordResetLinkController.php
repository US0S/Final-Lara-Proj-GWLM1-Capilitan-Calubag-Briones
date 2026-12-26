<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            $message = app()->environment('local') && config('mail.default') === 'log'
                ? 'If this address is eligible, the reset email was written to the local Laravel log.'
                : __($status);

            if ($request->expectsJson()) {
                return response()->json(['message' => $message]);
            }

            return back()->with('status', $message);
        }

        $message = trans($status);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => ['email' => [$message]],
            ], $status === Password::RESET_THROTTLED ? 429 : 422);
        }

        throw ValidationException::withMessages([
            'email' => [$message],
        ]);
    }
}
