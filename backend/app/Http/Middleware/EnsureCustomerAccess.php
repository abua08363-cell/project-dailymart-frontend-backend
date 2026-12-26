<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== 'customer') {
            return response()->json([
                'message' => 'Akses khusus akun customer.',
            ], 403);
        }

        return $next($request);
    }
}
