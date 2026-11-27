<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('access_token');

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $secret = config('app.key');
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));

            if (! isset($decoded->sub) || $decoded->type !== 'access') {
                return response()->json(['message' => 'Invalid token.'], 401);
            }

            $user = User::where('uuid', $decoded->sub)->first();

            if (! $user) {
                return response()->json(['message' => 'User not found.'], 401);
            }

            $request->setUserResolver(fn () => $user);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Token expired or invalid.'], 401);
        }

        return $next($request);
    }
}