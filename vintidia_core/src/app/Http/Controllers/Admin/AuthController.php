<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form() { return view('admin.login'); }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => ['required', 'string', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        // two limits: one per account + address, one per address
        $keys = ['admin|'.mb_strtolower($data['email']).'|'.$r->ip() => 5, 'admin|'.$r->ip() => 20];
        foreach ($keys as $k => $max) if (RateLimiter::tooManyAttempts($k, $max)) throw ValidationException::withMessages(['email' => __('Too many attempts. Try again in :n minutes.', ['n' => ceil(RateLimiter::availableIn($k) / 60)])]);
        if (! Auth::attempt($data + ['is_active' => true], $r->boolean('remember'))) {
            foreach ($keys as $k => $max) RateLimiter::hit($k, 900);
            throw ValidationException::withMessages(['email' => __('The email or password is not correct.')]);
        }
        RateLimiter::clear(array_key_first($keys));
        $r->session()->regenerate();
        $r->user()->forceFill(['last_login_at' => now()])->saveQuietly();
        \App\Models\AdminLog::add('Signed in');
        return redirect()->intended('/');
    }

    /** Header switch: changes the language now and keeps it as the user's default. */
    public function language(Request $r)
    {
        $d = $r->validate(['locale' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Support\Languages::all()))]]);
        $r->user()?->forceFill(['locale' => $d['locale']])->saveQuietly();
        Cookie::queue('vx_lang', $d['locale'], 60 * 24 * 365);
        app()->setLocale($d['locale']);
        return back()->with('ok', $r->user() ? __('Language saved as your default.') : null);
    }

    public function logout(Request $r)
    {
        Cookie::queue('vx_lang', $r->user()?->locale ?? \App\Support\Languages::default(), 60 * 24 * 365);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }

    public function profile() { return view('admin.profile'); }

    public function updateProfile(Request $r)
    {
        $u = $r->user();
        $data = $r->validate([
            'name' => ['required', 'string', 'max:80'], 'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$u->id],
            'password' => ['nullable', 'confirmed', Password::min(10)], 'current_password' => ['required', 'string'],
            'locale' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Support\Languages::all()))],
        ]);
        if (! Hash::check($data['current_password'], $u->password)) throw ValidationException::withMessages(['current_password' => __('The current password is not correct.')]);
        $u->fill(['name' => $data['name'], 'email' => $data['email'], 'locale' => $data['locale'] ?? $u->locale]);
        Cookie::queue('vx_lang', $u->locale, 60 * 24 * 365);
        if ($u->must_change_password && blank($data['password'] ?? null)) throw ValidationException::withMessages(['password' => __('Choose your own password.')]);
        if (filled($data['password'] ?? null)) { $u->password = $data['password']; $u->must_change_password = false; }
        $u->save();
        if (filled($data['password'] ?? null)) Auth::logoutOtherDevices($data['password']);
        \App\Models\AdminLog::add('Changed own account', '', filled($data['password'] ?? null) ? 'New password' : '');
        return back()->with('ok', __('Your account was saved.'));
    }
}
