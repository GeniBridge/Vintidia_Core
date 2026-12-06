<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signed-in administrators only: switched-off accounts leave at once; a first password must be changed. */
class AdminAccount
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if (! $u->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            return redirect('/login')->withErrors(['email' => __('This account is switched off.')]);
        }
        if ($u->must_change_password && ! $request->is('account', 'logout')) return redirect('/account')->with('bad', __('Choose your own password first.'));
        $res = $next($request);
        $res->headers->set('Cache-Control', 'no-store, private');
        return $res;
    }
}
