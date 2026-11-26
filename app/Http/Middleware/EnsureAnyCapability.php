<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAnyCapability
{
    public function handle(Request $request, Closure $next, string ...$capabilities): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['detail' => 'Unauthenticated.'], 401);
        }

        foreach ($capabilities as $capability) {
            if ($user->hasCapability($capability)) {
                return $next($request);
            }
        }

        return response()->json(['detail' => 'You do not have permission to perform this action.'], 403);
    }
}
