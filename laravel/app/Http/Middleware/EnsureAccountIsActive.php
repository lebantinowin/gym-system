<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public const SESSION_KEY = 'account_access_version';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->disabled_at || $user->access_version !== $request->session()->get(self::SESSION_KEY, 0))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
