<?php

namespace App\Http\Middleware;

use Closure;

class DecodeSpaceParams
{
    public function handle($request, Closure $next)
    {
        if ($request->is('api/third/list/*')) {
            $route = $request->route();
            
            foreach ($route->parameters() as $key => $value) {
                if ($value === '%20' || $value === ' ') {
                    $route->setParameter($key, '0');
                }
                
                // Para parámetros con comas que contengan %20
                if (str_contains($value, '%20')) {
                    $route->setParameter($key, str_replace('%20', '0', $value));
                }
            }
        }

        return $next($request);
    }
}