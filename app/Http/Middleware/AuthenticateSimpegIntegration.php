<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSimpegIntegration
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) config('services.simpeg.token', '');

        if ($expectedToken === '') {
            return response()->json([
                'message' => 'Integrasi SIMPEG belum dikonfigurasi.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $providedToken = $request->bearerToken();

        if (! is_string($providedToken) || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'message' => 'Tidak terautentikasi.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
