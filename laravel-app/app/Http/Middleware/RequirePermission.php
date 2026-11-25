<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    /**
     * Usage: ->middleware('permission:payments.create') or 'permission:reports.students|reports.financial' (any of).
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        $allowed = $user && collect(explode('|', $permissions))->contains(fn ($p) => $user->hasPermission($p));

        if (!$allowed) {
            return response([
                'message' => 'Unauthorized. You do not have permission to perform this action.',
            ], 403);
        }

        return $next($request);
    }
}
