<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SiteNotification;
use App\Security\OtpCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

// Second login step for administrators: a code sent to the admin email.
class TwoFactorController extends Controller
{
    private const MINUTES = 10;

    // Called after a correct password. The admin is not logged in until the code is entered.
    public static function begin(Request $request, User $admin)
    {
        $request->session()->put('two_factor', [
            'user_id' => $admin->id,
            'remember' => $request->boolean('remember'),
            'expires_at' => now()->addMinutes(self::MINUTES)->timestamp,
        ]);
        self::sendCode($admin);

        return redirect()->route('two-factor');
    }

    public function create(Request $request)
    {
        return $this->pendingAdmin($request) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $admin = $this->pendingAdmin($request);
        if (! $admin) {
            return redirect()->route('login')->withErrors(['email' => 'Your sign-in expired. Please sign in again.']);
        }
        if (! OtpCode::verify('login', (string) $admin->id, $data['code'])) {
            return back()->withErrors(['code' => 'Invalid or expired code. After 5 wrong attempts you need a new code.']);
        }

        $remember = $request->session()->pull('two_factor')['remember'];
        Auth::login($admin, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function resend(Request $request)
    {
        $admin = $this->pendingAdmin($request);
        if (! $admin) {
            return redirect()->route('login');
        }
        self::sendCode($admin);

        return back()->with('status', 'A new code has been sent.');
    }

    private function pendingAdmin(Request $request): ?User
    {
        $pending = $request->session()->get('two_factor');
        if (! $pending || $pending['expires_at'] < now()->timestamp) {
            return null;
        }

        return User::where('role', 'admin')->find($pending['user_id']);
    }

    private static function sendCode(User $admin): void
    {
        $code = OtpCode::issue('login', (string) $admin->id, self::MINUTES);
        Notification::route('mail', $admin->email)->notify(new SiteNotification(
            'Admin sign-in code',
            "Your sign-in code is {$code}. It expires in ".self::MINUTES.' minutes. If you did not try to sign in, change your password now.',
            route('two-factor'),
        ));
    }
}
