<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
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
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // The email is sent after the page has loaded, and the answer is always the same.
        // This way nobody can find out which emails have an account.
        $email = $request->input('email');
        defer(fn () => Password::sendResetLink(['email' => $email]));

        return back()
            ->with('status', 'If this email has an account, we have sent a 6-digit reset code and a reset link to it.')
            ->with('reset_email', $email);
    }
}
