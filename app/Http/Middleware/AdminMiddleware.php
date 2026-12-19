<?php

namespace App\Http\Middleware;

use App\Support\RecycleBin;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            // End old member sessions so the guest login page is reachable again.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_unless($request->isMethod('GET') && ! $request->expectsJson(), 403);

            return redirect()->route('login');
        }

        // XAMPP installations may run without a scheduler. Also sweep on the
        // first admin page load each hour and when the bin is opened.
        if ($request->isMethod('GET') && ! $request->expectsJson()
            && ($request->routeIs('recycle-bin') || Cache::add('gym:trash-sweep', true, now()->addHour()))) {
            RecycleBin::purgeExpired();
        }

        return $next($request);
    }
}
