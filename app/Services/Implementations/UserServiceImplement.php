<?php
    namespace App\Services\Implementations;

use App\Models\ModelHasRoles;
use App\Services\Interfaces\UserServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\User;
    use App\Validator\{UserValidator, ProfileValidator};
    use App\Traits\Commons;
    use Illuminate\Support\Facades\Hash;
    use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

    class UserServiceImplement implements UserServiceInterface {

        use Commons;

        private $user;
        private $validator;
        private $profileValidator;

        function __construct(UserValidator $validator, ProfileValidator $profileValidator){
            $this->user = new User;
            $this->validator = $validator;
            $this->profileValidator = $profileValidator;
        }    

        function list(string $user, int $displayAll, int $getSpecific){
            try {
                $users = explode(',', urldecode($user));
                $sql = $this->user->from('users as u')
                ->with('roles:id,name')
                ->select(
                    'u.id',
                    'u.document_number as documentNumber',
                    'u.name as name',
                    'u.phone as phone',
                    'u.email as email',
                    'u.active as active',
                )
                ->when($getSpecific === 1, function ($query) use ($users) {
                    return $query->whereIn('u.id', $users);
                })
                ->when($displayAll !== 1  , function ($query) use ($users) {
                    return $query->where(function ($query) use ($users) {
                        $query->where('u.active', 1)
                            ->orWhereIn('u.id', $users);
                    });
                })
                ->get();

                if (count($sql) > 0){
                    $data = $sql->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'documentNumber' => $item->documentNumber,
                            'name' => $item->name,
                            'phone' => $item->phone,
                            'email' => $item->email,
                            'active' => $item->active,
                            'roles' => $item->roles->pluck('name')->values()->toArray(),
                        ];
                    });
                    return response()->json([
                        'data' => $data
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay usuarios para mostrar',
                                'detail' => 'Aun no ha registrado ninguna zona'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los usuarios',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $user){
            try {
                $validation = $this->validate($this->validator, $user, null, 'registrar', 'usuario', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::transaction(function () use ($user) {
                    $sql = $this->user::create([
                        'document_number' => $user['documentNumber'],
                        'name' => $user['name'],
                        'phone' => $user['phone'],
                        'email' => $user['email'],
                        'active' => $user['active'],
                        'password' => empty($user['password']) ? Hash::make($user['documentNumber']) : Hash::make($user['password']),
                    ]);                 
                    $sql->assignRole($user['roles']);
                });
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Usuario registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el usuario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $user, int $id){
            try {
                $validation = $this->validate($this->validator, $user, $id, 'actualizar', 'usuario', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->user::find($id);
                if(!empty($sql)) {
                    DB::transaction(function () use ($sql, $user, $id) {
                        $sql->document_number = $user['documentNumber'];
                        $sql->name = $user['name'];
                        $sql->phone = $user['phone'];
                        $sql->email = $user['email'];
                        $sql->active = $user['active'];
                        $sql->password = empty($user['password']) ? $sql->password : Hash::make($user['password']);
                        $sql->save();
                        $sql->roles()->detach();
                        $sql->assignRole($user['roles']);
                    });
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Usuario actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el usuario',
                                'detail' => 'El usuario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el usuario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->user::find($id);
                if(!empty($sql)) {
                    if ($sql->system === 0) {
                        DB::beginTransaction();
                        ModelHasRoles::where('model_id', $id)->delete();
                        $sql->delete();
                        DB::commit();
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Usuario eliminado con éxito',
                                    'detail' => null
                                ]
                            ]
                        ], Response::HTTP_OK);
                    } else {
                        DB::rollBack();
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Advertencia al eliminar el usuario',
                                    'detail' => 'No se pueden eliminar registros de sistema'
                                ]
                            ]
                        ], Response::HTTP_INTERNAL_SERVER_ERROR);
                    }
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el usuario',
                                'detail' => 'El usuario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el usuario',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el usuario',
                                'detail' => 'El usuario se encuentra asociado a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->user::select(
                    'id',
                    'document_number as documentNumber',
                    'name',
                    'email',
                    'phone',
                    'active',
                    'system',
                )
                ->where('id', $id)
                ->first();
                if(!empty($sql)) {
                    $roles = $sql->roles->pluck('id');
                    unset($sql->roles);
                    $sql->roles = $roles;
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El usuario no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el usuario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function updateProfile(array $user, int $id){
            try {
                $validation = $this->validate($this->profileValidator, $user, $id, 'actualizar', 'perfil', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->user::find($id);
                if(!empty($sql)) {
                    $sql->password = Hash::make($user['password']);
                    $sql->save();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Perfil actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el perfil',
                                'detail' => 'El usuario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el perfil',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>