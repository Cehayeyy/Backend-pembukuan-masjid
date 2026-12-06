<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request and verify the active user possesses one of the allowed roles.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Forbidden. Akun pengguna sedang dinonaktifkan.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($roles !== [] && ! in_array($user->role->value, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden. Anda tidak memiliki hak akses untuk endpoint ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
