<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin area guard. Usage in routes:
 *   EnsureAdmin::class            -> admin or manager
 *   EnsureAdmin::class.':admin'   -> admin only (payment credentials, settings)
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login');
        }

        $allowed = $roles ?: ['admin', 'manager'];
        abort_unless(in_array(Auth::user()->role, $allowed, true), 403, 'You do not have permission for this page.');

        return $next($request);
    }
}
