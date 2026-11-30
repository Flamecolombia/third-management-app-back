<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Passport\Http\Middleware\CheckClientCredentials;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Auth\AuthenticationException;

class ClientAuthenticate
{
    public function handle(Request $request, Closure $next, ...$scopes)
    {
        try {
            return app(CheckClientCredentials::class)
                ->handle($request, $next, ...$scopes);

        } catch (AuthenticationException $e) {

            return response()->json([
                'message' => [
                    [
                        'text' => 'Acceso no autorizado',
                        'detail' => 'El token de aplicación es inválido o ha expirado.',
                    ]
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }
    }
}