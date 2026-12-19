<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The seeded demo accounts are shared by every reviewer and their password is
 * public, so their profile, password and existence must not be changeable.
 */
class ProtectDemoAccounts
{
    public const DOMAIN = '@draftspace.test';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() && str_ends_with((string) $request->user()?->email, self::DOMAIN)) {
            abort(403, 'Demo accounts cannot be changed. Register your own account to try settings.');
        }

        return $next($request);
    }
}
