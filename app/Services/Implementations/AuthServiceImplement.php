<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\AuthServiceInterface;
    use Illuminate\Support\Facades\{Hash, Auth, Http, Log};
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{
        OauthClient,
        User,
        OauthAccessToken,
        ThirdRegistration,
};

    class AuthServiceImplement implements AuthServiceInterface{

        private $oauthClient;
        private $oauthAccessToken;
        private $user;

        function __construct(){            
            $this->oauthClient = new OauthClient;
            $this->user = new User;
            $this->oauthAccessToken = new OauthAccessToken;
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
                                ->get();
                                $roles = $user->getRoleNames();
                                $dataPermissions = [];
                                $menu = [];
                                foreach ($permissions as $permission) {
                                    $menu[$permission->menuGroupId]['name'] = $permission->menuGroupName;
                                    $menu[$permission->menuGroupId]['caption'] = $permission->menuGroupCaption;
                                    $menu[$permission->menuGroupId]['icon'] = $permission->menuGroupIcon;
                                    $menu[$permission->menuGroupId]['options'][] = [
                                        'route' => $permission->routePath,
                                        'caption' => $permission->permissionsGroupCaption,
                                        'menu' => $permission->menuGroupId
                                    ];
                                    $dataPermissions[] = [
                                        'name' => $permission->permissionName,
                                        'caption' => $permission->permissionCaption
                                    ];
                                }

                                $menu = array_values($menu);

                                foreach ($menu as $index => $item) {
                                    $menu[$index]['options'] = array_values(array_unique($item['options'], SORT_REGULAR));
                                }

                                $userData = array(
                                    'name' => $user->name,
                                    'document' => $user->document_number,
                                    'user' => $user->id
                                );
                                return response()->json([
                                    'token' => $token,
                                    'user' => $userData,
                                    'permissions' => array_values(array_unique($dataPermissions, SORT_REGULAR)),
                                    'menu' => array_values(array_unique($menu, SORT_REGULAR)),
                                    'roles' => $roles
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
                            'detail' => 'Por favor, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function thirdLogin(string $code, string $nit){
            try {
                $thirdRegistrationCount = ThirdRegistration::where('nit', $nit)
                ->where('code', $code)
                ->count();

                if(!empty($thirdRegistrationCount)) {
                    $grantClient = $this->oauthClient->select(
                        'id as clientId',
                        'secret as clientSecret',
                    )
                    ->where('password_client', 0)
                    ->where('personal_access_client', 0)
                    ->where('revoked', 0)
                    ->first();

                    if (!empty($grantClient)) {
                        $clientId = $grantClient->clientId;
                        $clientSecret = $grantClient->clientSecret;
                        $response = Http::asForm()->post(config('app.url') . '/oauth/token', [
                            'grant_type'    => 'client_credentials',
                            'client_id'     => $clientId,
                            'client_secret' => $clientSecret,
                            'scope' => '*',
                        ]);

                        $data = $response->json();
                        $accessToken = $data['access_token'] ?? null;

                        if(!is_null($accessToken)) {
                            return response()->json([
                                'token' => $accessToken
                            ], Response::HTTP_OK);
                        } else {
                            return response()->json([
                                'message' => [
                                    [
                                        'text' => 'No se ha podido iniciar la sesión',
                                        'detail' => 'El token no puedo ser generado'
                                    ]
                                ]
                            ], Response::HTTP_INTERNAL_SERVER_ERROR);
                        }
                    } else {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'No se ha podido iniciar la sesión',
                                    'detail' => 'No se encontró un cliente válido, por favor, contacte con un administrador'
                                ]
                            ]
                        ], Response::HTTP_INTERNAL_SERVER_ERROR);
                    }
                    
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se ha podido iniciar la sesión',
                                'detail' => 'No se encontró un proceso con los datos ingresados'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Throwable $t) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error en el servicio',
                            'detail' => 'Por favor, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function logout(){
            try {
                $id = Auth::user()->id;
                $this->oauthAccessToken::where('user_id', '=', $id)
                    ->delete();
                return response()->json([], Response::HTTP_OK);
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