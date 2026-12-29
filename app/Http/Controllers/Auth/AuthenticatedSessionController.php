<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        $adminDomain = config('toolcycle.admin_domain');
        $isAdminPortal = $adminDomain && strcasecmp($request->getHost(), $adminDomain) === 0;

        return view($isAdminPortal ? 'auth.admin-login' : 'auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $adminDomain = config('toolcycle.admin_domain');
        if ($adminDomain) {
            $onAdminDomain = strcasecmp($request->getHost(), $adminDomain) === 0;
            $isAdmin = $request->user()->isAdmin();

            if ($onAdminDomain && ! $isAdmin) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => 'This portal is for administrators only. Please sign in on the main store.',
                ]);
            }

            if (! $onAdminDomain && $isAdmin) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => "Administrator accounts must sign in via the Admin Portal ({$adminDomain}).",
                ]);
            }
        }

        if ($request->user()->isAdmin() && config('toolcycle.admin_two_factor')) {
            $admin = $request->user();
            Auth::guard('web')->logout();

            return TwoFactorController::begin($request, $admin);
        }

        $request->session()->regenerate();

        $fallback = $request->user()->isAdmin()
            ? route('admin.dashboard')
            : route('dashboard', absolute: false);

        return redirect()->intended($fallback);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
