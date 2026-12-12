<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only a signed-in admin through. With no ADMIN_PASSWORD set, the admin pages do not exist.
 */
class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (blank(config('admin.password'))) {
            abort(404);
        }

        if ($request->session()->get('admin') !== true) {
            return redirect()->route('admin.login');
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
