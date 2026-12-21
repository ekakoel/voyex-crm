<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Throwable;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $credentials = [
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ];

        try {
            $status = Password::sendResetLink($credentials);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => ui_phrase('We could not send the reset email right now. Please try again later.')]);
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput($credentials)
                ->withErrors(['email' => ui_phrase('Please wait before retrying.')]);
        }

        // Return a generic success message to prevent user email enumeration.
        return back()->with('status', ui_phrase('If your email is registered, a password reset link has been sent.'));
    }
}
