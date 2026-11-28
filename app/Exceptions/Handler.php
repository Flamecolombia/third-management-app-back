<?php

namespace App\Exceptions;

use App\Models\Permission;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpFoundation\Response;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (\Throwable $e, $request) {
            if ($e instanceof UnauthorizedException) {
                $permissions = $e->getRequiredPermissions();
                $permissionNames = Permission::select('caption')->whereIn('name', $permissions)->get();
                $response = $permissionNames->count() > 0 ? ' ('.$permissionNames->pluck('caption')->implode(', ').')' : '';
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No tienes permiso para realizar esta acción'.$response,
                            'detail' => 'Para obtener autorización, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_FORBIDDEN);
            } else if ($e instanceof \PDOException) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un problema al conectar con la base de datos',
                            'detail' => 'Por favor informe a un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        });
    }
}
