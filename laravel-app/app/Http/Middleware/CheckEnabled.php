<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckEnabled
{
    /**
     * Reject requests from disabled accounts (their tokens are also revoked on disable).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isEnabled()) {
            return response([
                'message' => 'Unauthorized. Account is disabled.'
            ], 403);
        }

        // Every account except the Director works inside one branch
        if ($request->user()->isMissingBranch()) {
            return response([
                'message' => 'Unauthorized. Your account is not assigned to a branch. Please contact the Director.'
            ], 403);
        }

        return $next($request);
    }
}
