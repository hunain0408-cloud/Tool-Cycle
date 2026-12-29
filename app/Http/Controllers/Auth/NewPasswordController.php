<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Security\OtpCode;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request via reset link token.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = $this->applyReset($request->only('email', 'password', 'password_confirmation', 'token'), $request->password);

        if ($status == Password::PASSWORD_RESET) {
            return $request->user()
                ? redirect()->route('profile.edit')->with('success', __($status))
                : redirect()->route('login')->with('status', __($status));
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => 'This reset request is invalid or has expired. Please request a new one.']);
    }

    /**
     * Handle password reset using the 6-digit email verification code.
     */
    public function storeWithCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = $data['email'];
        $token = Cache::get("otp:reset_token:{$email}");

        if (! $token || ! OtpCode::verify('reset', $email, $data['code'])) {
            return back()->withInput($request->only('email', 'code'))->withErrors(['code' => 'Invalid or expired reset code. Please request a new one.']);
        }

        $status = $this->applyReset([
            'email' => $email,
            'password' => $data['password'],
            'password_confirmation' => $data['password'],
            'token' => $token,
        ], $data['password']);

        Cache::forget("otp:reset_token:{$email}");

        if ($status == Password::PASSWORD_RESET) {
            return $request->user()
                ? redirect()->route('profile.edit')->with('success', __($status))
                : redirect()->route('login')->with('status', __($status));
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => 'This reset request is invalid or has expired. Please request a new one.']);
    }

    private function applyReset(array $credentials, string $newPassword): string
    {
        $status = Password::reset(
            $credentials,
            function (User $user) use ($newPassword) {
                $user->forceFill([
                    'password' => Hash::make($newPassword),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // Other devices are logged out by the changed password. A logged-in user stays logged in here.
        if ($current = Auth::user()) {
            Auth::setUser($current->fresh());
        }

        return $status;
    }
}
