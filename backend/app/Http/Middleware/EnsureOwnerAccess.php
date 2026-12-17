<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== 'owner') {
            return response()->json([
                'message' => 'Fitur ini hanya dapat diakses oleh owner.',
            ], 403);
        }

        return $next($request);
    }
}
