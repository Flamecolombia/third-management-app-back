<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\AuthServiceInterface;
    use Illuminate\Support\Facades\{Hash, Auth, Http, Log, DB};
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{
        OauthClient,
        User,
        OauthAccessToken,
    };
    use App\Validator\AuthValidator;
    use App\Traits\Commons;
    use App\Traits\SendEmail;
    use Carbon\Carbon;
    use Illuminate\Support\Str;

    class AuthServiceImplement implements AuthServiceInterface{

        use Commons, SendEmail;

        private $oauthClient;
        private $oauthAccessToken;
        private $user;
        private $validator;

        function __construct(AuthValidator $validator){            
            $this->oauthClient = new OauthClient;
            $this->user = new User;
            $this->oauthAccessToken = new OauthAccessToken;
            $this->validator = $validator;
        }    

        function getActiveToken(){
            try {
                $sql = $this->oauthClient->select('secret as key')
                            ->where('password_client', 1)
                            ->where('revoked', 0)
                            ->first();
                  
                $oauthClient = !empty($sql) ? $sql->key : null;

                if (!empty($oauthClient)){
                    return response()->json([
                        'key' => $oauthClient
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => ['Actualmente no es posible iniciar sesión, por favor contacte con un administrador']
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => ['Se ha presentado un error al preparar el inicio de sesión, por favor contacte con un administrador']
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function login(string $documentNumber, string $password){
            try {
                $user = $this->user::where('document_number', $documentNumber)->first();
                if (!empty($user)) {
                    if ($user->active === 1) {
                        if(Auth::attempt(['document_number' => $documentNumber, 'password' => $password])){
                            $grantClient = $this->oauthClient->select('secret as key')
                                ->where('password_client', 1)
                                ->where('revoked', 0)
                                ->first();

                            $grantClient = !empty($grantClient) ? $grantClient->key : null;

                            if (!empty($grantClient)) {
                                $this->oauthAccessToken::where('user_id', '=', $user->id)
                                    ->delete();
                                $token = $user->createToken($grantClient)->accessToken;
                                // $permissions = $user->getPermissionsViaRoles();
                                $permissions = User::from('users as u')
                                ->select(
                                    'p.name as permissionName',
                                    'p.caption as permissionCaption',
                                    'p.menu as display',
                                    'pg.route_path as routePath',
                                    'pg.caption as permissionsGroupCaption',
                                    'mg.name as menuGroupName',
                                    'mg.caption as menuGroupCaption',
                                    'mg.icon as menuGroupIcon',
                                    'mg.id as menuGroupId',
                                )
                                ->join('model_has_roles as mhr', 'u.id', 'mhr.model_id')
                                ->join('role_has_permissions as rhp', 'mhr.role_id', 'rhp.role_id')
                                ->join('permissions as p', 'rhp.permission_id', 'p.id')
                                ->join('permissions_groups as pg', 'p.permissions_group', 'pg.id')
                                ->join('menu_groups as mg', 'pg.menu_group', 'mg.id')
                                ->where('u.id', $user->id)
                                ->orderBy('mg.position', 'ASC')
                                ->orderBy('pg.position', 'ASC')
                                ->get();

                                $roles = $user->getRoleNames();

                                $menu = collect($permissions)
                                ->groupBy('menuGroupName')
                                ->filter(function ($group) {
                                    return $group->contains('display', 1);
                                })->map(function ($group) {
                                    $first = $group->first();

                                    $options = $group
                                    ->filter(function ($permission) {
                                        return $permission->display == 1;
                                    })
                                    ->unique(function ($permission) {
                                        return $permission->routePath . '-' .
                                            $permission->permissionsGroupCaption;
                                    })
                                    ->map(function ($permission) {
                                        return [
                                            'route' => $permission->routePath,
                                            'caption' => $permission->permissionsGroupCaption,
                                        ];
                                    })
                                    ->values();

                                    return [
                                        'name' => $first->menuGroupName,
                                        'caption' => $first->menuGroupCaption,
                                        'icon' => $first->menuGroupIcon,
                                        'options' => $options,
                                    ];
                                })->values();

                                $dataPermissions = collect($permissions)
                                ->map(function ($permission) {
                                    return [
                                        'name' => $permission->permissionName,
                                        'caption' => $permission->permissionCaption,
                                    ];
                                })
                                ->values()
                                ->toArray();

                                $userData = array(
                                    'name' => $user->name,
                                    'document' => $user->document_number,
                                    'user' => $user->id
                                );
                                $homeUrl = DB::table('roles as r')
                                    ->join('model_has_roles as mhr', 'r.id', 'mhr.role_id')
                                    ->where('mhr.model_id', $user->id)
                                    ->where('mhr.model_type', 'App\\Models\\User')
                                    ->whereNotNull('r.home_url')
                                    ->where('r.home_url', '!=', '')
                                    ->value('r.home_url');
                                if (!$homeUrl) {
                                    $firstMenu = $menu->first();
                                    $firstOption = $firstMenu && count($firstMenu['options']) > 0 ? $firstMenu['options'][0] : null;
                                    $homeUrl = $firstOption ? $firstOption['route'] : '/';
                                }

                                return response()->json([
                                    'token' => $token,
                                    'user' => $userData,
                                    'permissions' => $dataPermissions,
                                    'menu' => $menu,
                                    'roles' => $roles,
                                    'homeUrl' => $homeUrl
                                ], Response::HTTP_OK);
                            } else {
                                return response()->json([
                                    'message' => [
                                        [
                                            'text' => 'Error de autenticación',
                                            'detail' => 'Se ha presentado un inconveniente al generar el token de sesión'
                                        ]
                                    ]
                                ], Response::HTTP_NOT_FOUND);
                            }
                        } else {
                            return response()->json([
                                'message' => [
                                    [
                                        'text' => 'Error de autenticación',
                                        'detail' => 'La contraseña ingresada es incorrecta'
                                    ]
                                ]
                            ], Response::HTTP_NOT_FOUND);
                        }
                    } else {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Error de autenticación',
                                    'detail' => 'El usuario con el número de documento "'.$documentNumber.'" se encuentra inactivo'
                                ]
                            ]
                        ], Response::HTTP_NOT_FOUND);
                    }
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Error de autenticación',
                                'detail' => 'El usuario con el número de documento "'.$documentNumber.'" no se encuentra registrado'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $t) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error en el servicio',
                            'detail' => 'Por favor, contacte con un administrador'.$t->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function logout(){
            try {
                if (isset(Auth::user()->id)) {
                    $id = Auth::user()->id;
                    $this->oauthAccessToken::where('user_id', '=', $id)
                    ->delete();
                }
                return response()->json([], Response::HTTP_OK);
            } catch (\Throwable $t) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error en el servicio',
                            'detail' => 'por favor, contacte con un administrador',
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function requestResetPassword(array $data){
            try {
                $validation = $this->validate($this->validator, $data, null, 'solicitar', 'actualización de contraseña', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $user = User::where('document_number', $data['nit'])
                ->where('email',  $data['email'])
                ->first();
                if(!empty($user)) {
                    $lastRequestDate = $user->password_date;
                    if (is_null($lastRequestDate) || now()->gt(Carbon::parse($lastRequestDate)->addMinutes(5))) {
                        $code = (string) Str::uuid();
                        $user->password_code = $code;
                        $user->password_date = now();
                        $user->save();
                        $this->sendCustomHtmlEmail(
                            recipient: $data['email'],
                            subject: 'Solicitud de reestablecimiento de contraseña',
                            data: ['code' => $code],
                            bladeView: 'emails.resetPassword',
                        );
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Se ha enviado un correo electrónico con indicaciones',
                                    'detail' => 'Por favor, verifique, y de no encontrarlo, revise su bandeja de spam'
                                ]
                            ]
                        ], Response::HTTP_OK);
                    } else {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'No se puede reestablecer la contraseña',
                                    'detail' => 'Debe esperar 5 minutos despues de la última solicitud de reestablecimiento'
                                ]
                            ]
                        ], Response::HTTP_INTERNAL_SERVER_ERROR);
                    }
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se puede reestablecer la contraseña',
                                'detail' => 'No existe un usuario con el numero de documento y correo electrónico ingresados'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Throwable $t) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error en el servicio',
                            'detail' => 'por favor, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function resetPassword(array $data){
            try {
                $code = $data['code'];
                $user = User::where('password_code', $code)->first();
                if(!empty($user)) {
                    $requestDate = $user->password_date;
                    if (!is_null($requestDate) && now()->lte(Carbon::parse($requestDate)->addMinutes(10))) {
                        $user->password = Hash::make($data['password']);
                        $user->password_code = '';
                        $user->password_date = null;
                        $user->save();
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Se ha reestablecido su contraseña',
                                    'detail' => 'Será redirigido al menu de inicio de sesión'
                                ]
                            ]
                        ], Response::HTTP_OK);
                    } else {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'La solicitud de reestablecimiento ya ha caducado',
                                    'detail' => 'Realice una nueva solicitud'
                                ]
                            ]
                        ], Response::HTTP_INTERNAL_SERVER_ERROR);
                    }
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se pudo reestablecer la contraseña',
                                'detail' => 'No se encontró la solicitud'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Throwable $t) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error en el servicio',
                            'detail' => 'por favor, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>