<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Security\NotTemporaryEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $adminDomain = config('toolcycle.admin_domain');
        if ($adminDomain && strcasecmp($request->getHost(), $adminDomain) === 0) {
            return redirect()->away(rtrim((string) config('app.url'), '/').'/register');
        }

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $isSeller = $request->input('account_type') === 'seller';

        $data = $request->validate([
            'account_type' => ['required', 'in:customer,seller'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users', new NotTemporaryEmail],
            'password' => ['required', 'confirmed', Password::defaults()],
            ...($isSeller ? [
                'shop_name' => ['required', 'string', 'max:255'],
                'whatsapp' => ['required', 'regex:/^(\+?92|0)3\d{9}$/'],
                'city' => ['required', Rule::in(config('toolcycle.cities'))],
                'address' => ['required', 'string', 'max:255'],
            ] : []),
        ], [
            'email.unique' => 'This user already exists.',
            'whatsapp.regex' => 'Enter a Pakistani mobile number, for example 03001234567.',
        ]);

        $user = DB::transaction(function () use ($data, $isSeller) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->role = $data['account_type'];
            $user->save();

            if ($isSeller) {
                $user->sellerProfile()->create([...$data, 'profession' => 'shop_owner']);
            }

            return $user;
        });

        event(new Registered($user)); // sends the verification email
        Auth::login($user);
        $request->session()->regenerate();

        return redirect(route('dashboard', absolute: false));
    }
}
