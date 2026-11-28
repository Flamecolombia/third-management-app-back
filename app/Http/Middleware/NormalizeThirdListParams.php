<?php

namespace App\Http\Middleware;

use Closure;

class NormalizeThirdListParams
{
    public function handle($request, Closure $next)
    {
        if ($request->is('api/third/list/*')) {
            $route = $request->route();
            
            // Normaliza cada parámetro de la ruta
            foreach ($route->parameters() as $key => $value) {
                $normalized = $this->normalizeParameter($value);
                $route->setParameter($key, $normalized);
            }
        }

        return $next($request);
    }

    private function normalizeParameter($value)
    {
        $decoded = urldecode($value);
        
        // Reemplaza espacios, %20 y null por 0
        if (in_array($decoded, [' ', '%20', 'null', 'NULL'])) {
            return '0';
        }
        
        // Para parámetros con comas (como el tercer parámetro)
        if (str_contains($decoded, ',')) {
            return str_replace(['null', ' ', '%20'], '0', $decoded);
        }
        
        return $decoded;
    }
}