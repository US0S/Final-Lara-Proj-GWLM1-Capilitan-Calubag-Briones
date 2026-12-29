@extends('layouts.password-reset')

@section('title', 'Reset password')

@section('content')
    <div id="password-reset-feedback" hidden aria-live="polite" tabindex="-1" class="hidden"></div>

    <div class="mb-6 flex items-start gap-4">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-100">
            <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5A2.25 2.25 0 0 1 19.5 19.5h-15a2.25 2.25 0 0 1-2.25-2.25V6.75M21.75 6.75A2.25 2.25 0 0 0 19.5 4.5h-15A2.25 2.25 0 0 0 2.25 6.75m19.5 0-8.47 5.65a2.25 2.25 0 0 1-2.5 0L2.25 6.75" />
            </svg>
        </span>
        <div class="pt-0.5">
            <p class="text-sm font-semibold text-slate-900">Recover your account</p>
            <p class="mt-1 text-sm leading-6 text-slate-600">Enter your email and we’ll send a reset link if the account is eligible.</p>
        </div>
    </div>

    <form id="password-reset-form" method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm shadow-sm placeholder:text-slate-400 focus:border-[#04391a] focus:ring-[#04391a]">
        </div>
        <button type="submit" class="w-full rounded-xl bg-[#04391a] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#032b14] focus:outline-none focus:ring-2 focus:ring-[#04391a] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70">Send reset link</button>
    </form>

    <form method="GET" action="{{ route('login') }}" class="mt-4 text-center">
        <button type="submit" name="from" value="password-reset" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border-0 bg-transparent px-4 py-2 font-medium text-[#04391a] transition hover:text-[#032b14] focus:outline-none focus:ring-2 focus:ring-[#04391a] focus:ring-offset-2">
            <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="m10.5 19.5-7.5-7.5 7.5-7.5M3 12h18" />
            </svg>
            Back to sign in
        </button>
    </form>

    <script>
        (() => {
            const form = document.getElementById('password-reset-form');
            const feedback = document.getElementById('password-reset-feedback');
            const submitButton = form?.querySelector('button[type="submit"]');

            if (!(form instanceof HTMLFormElement) || !(feedback instanceof HTMLDivElement) || !(submitButton instanceof HTMLButtonElement)) {
                return;
            }

            const idleLabel = submitButton.textContent.trim();

            const showFeedback = (kind, message) => {
                const isSuccess = kind === 'success';
                feedback.className = isSuccess
                    ? 'mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-900'
                    : 'mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 text-red-800';
                feedback.setAttribute('role', isSuccess ? 'status' : 'alert');
                feedback.setAttribute('aria-live', isSuccess ? 'polite' : 'assertive');
                feedback.textContent = message;
                feedback.hidden = false;
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                if (submitButton.disabled) {
                    return;
                }

                feedback.hidden = true;
                feedback.textContent = '';
                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
                submitButton.textContent = 'Sending...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    let payload = null;

                    if (response.headers.get('content-type')?.includes('application/json')) {
                        try {
                            payload = await response.json();
                        } catch {
                            payload = null;
                        }
                    }

                    if (response.ok && typeof payload?.message === 'string') {
                        showFeedback('success', payload.message);
                    } else if (response.status === 419) {
                        showFeedback('error', 'Your session expired. Refresh the page and try again.');
                    } else if (response.status === 429) {
                        showFeedback('error', 'Too many requests. Wait one minute before trying again.');
                    } else if (response.status === 422) {
                        const message = payload?.errors?.email?.[0] || payload?.message || 'Please enter a valid email address.';
                        showFeedback('error', message);
                    } else if (response.status >= 500) {
                        showFeedback('error', 'The server could not process your request. Please try again later.');
                    } else {
                        showFeedback('error', payload?.message || 'The reset link could not be requested. Please try again.');
                    }
                } catch {
                    showFeedback('error', 'Could not reach the server. Check your connection and try again.');
                } finally {
                    submitButton.disabled = false;
                    submitButton.removeAttribute('aria-busy');
                    submitButton.textContent = idleLabel;
                }
            });
        })();
    </script>
@endsection
