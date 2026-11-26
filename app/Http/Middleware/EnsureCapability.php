<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCapability
{
    public function handle(Request $request, Closure $next, string $capability): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['detail' => 'Unauthenticated.'], 401);
        }

        if (!$user->hasCapability($capability)) {
            return response()->json(['detail' => 'You do not have permission to perform this action.'], 403);
        }

        return $next($request);
    }
}
