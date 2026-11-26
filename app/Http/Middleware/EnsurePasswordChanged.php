<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->force_password_change) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'detail' => 'Password change required before accessing this resource.',
                    'force_password_change' => true,
                ], 403);
            }

            return redirect()->route('auth.password-change');
        }

        return $next($request);
    }
}
