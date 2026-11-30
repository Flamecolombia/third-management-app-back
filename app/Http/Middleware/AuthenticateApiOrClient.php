<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pipeline\Pipeline;

class AuthenticateApiOrClient
{
    public function handle(Request $request, Closure $next)
    {
        // Token de usuario convencional
        if (Auth::guard('api')->check()) {
            return $next($request);
        }

        // Token Client Credentials
        return app(Pipeline::class)
            ->send($request)
            ->through([
                ClientAuthenticate::class
            ])
            ->then($next);
    }
}