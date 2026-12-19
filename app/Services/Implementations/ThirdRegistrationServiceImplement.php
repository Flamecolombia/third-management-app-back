<?php
namespace App\Services\Implementations;

use App\Exceptions\CustomException;
use App\Services\Interfaces\ThirdRegistrationServiceInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Validator\ThirdRegistrationValidator;
use App\Traits\Commons;
use Illuminate\Support\Facades\DB;
use App\Models\{
    AuditorThirdRegistration,
    FormThirdRegistration,
    FormThirdRegistrationValue,
    SupportThirdRegistration,
    SupportThirdRegistrationValue,
    Third,
    ThirdCheckThirdRegistration,
    ThirdRegistration,
    ThirdTypeThirdRegistration,
    TnsThird,
    User,
};
use Spatie\Permission\Models\Role as SPRole;
use App\Traits\SendEmail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ThirdRegistrationServiceImplement implements ThirdRegistrationServiceInterface {

    use Commons, SendEmail;

    private $thirdRegistration;
    private $validator;

    function __construct(ThirdRegistrationValidator $validator){
        $this->thirdRegistration = new ThirdRegistration();
        $this->validator = $validator;
    }

    function list(string $thirdRegistration, int $displayAll, int $getSpecific){
        try {
            $thirdRegistration = explode(',', $thirdRegistration);
            $sql = $this->thirdRegistration->from('third_registrations as tr')
            ->select(
                'tr.id',
                'tr.nit',
                'tr.email',
                'tr.status as statusCode',
                DB::Raw('CASE
                    WHEN tr.status = "I" THEN "INICIADO"
                    WHEN tr.status = "PA" THEN "PENDIENTE DE AUDITORÍA"
                    WHEN tr.status = "O" THEN "OBSERVADO"
                    WHEN tr.status = "A" THEN "APROBADO"
                    WHEN tr.status = "C" THEN "CANCELADO"
                END AS status'),
                DB::Raw('DATE_FORMAT(created_at, "%d/%m/%Y") as date'),
            )
            ->when($getSpecific === 1, function ($query) use ($thirdRegistration) {
                return $query->whereIn('tr.id', $thirdRegistration);
            })
            ->when($displayAll !== 1  , function ($query) {
                return $query->where(function ($query) {
                    $query->whereIn('tr.status', ['R', 'I', 'PA', 'O']);
                });
            })
            ->get();

            if (count($sql) > 0){
                return response()->json([
                    'data' => $sql
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No hay registros para mostrar',
                            'detail' => 'Aún no se ha registrado ninguna alta de tercero'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al cargar las altas de tercero',
                        'detail' => 'intente recargando la página'.$e->getMessage()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function create(array $thirdRegistration){
        try {
            $countCurrents = ThirdRegistration::where('nit', $thirdRegistration['nit'])
            ->whereIn('status', ['I', 'PA', 'O'])
            ->count();
            if ($countCurrents > 0) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Ya hay una solicitud en proceso para este NIT',
                            'detail' => 'Por favor verífique'
                        ]
                    ]
                ], Response::HTTP_BAD_REQUEST);
            }
            $validation = $this->validate($this->validator, $thirdRegistration, null, 'registrar', 'alta de tercero', null);
            if ($validation['success'] === false) {
                return response()->json([
                    'message' => $validation['message']
                ], Response::HTTP_BAD_REQUEST);
            }
            // verify third in tns
            if ($thirdRegistration['newThird'] === true) {
                $thirdRegistration['tnsThird'] === null;
                $verifyTnsThird = TnsThird::where('NIT', $thirdRegistration['nit'])->count();
                if ($verifyTnsThird > 0) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El tercero con NIT ingresado ya se encuentra en TNS',
                                'detail' => 'Inicie el proceso desde el menú desplegable'
                            ]
                        ]
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            DB::beginTransaction();
            $userId = Auth::guard('api')->id();
            // create third user for login
            $thirdUserData = [
                'document_number' => $thirdRegistration['nit'],
                'name' => $thirdRegistration['name'],
                'phone' => '000000000',
                'email' => $thirdRegistration['email'],
                'password' => Hash::make((string) Str::uuid()),
                'active' => 1,
            ];
            $thirdUserQuery = User::firstOrNew(
                ['document_number' => $thirdRegistration['nit']]
            );
            $existsUser = true;
            if (!$thirdUserQuery->exists) {
                $existsUser = false;
                $thirdUserQuery->fill($thirdUserData)->save();
            } 
            $thirdUserId = $thirdUserQuery->id;
            // create third
            $thirdData = [
                'nit' => $thirdRegistration['nit'],
                'name' => $thirdRegistration['name'],
                'tns_id' => $thirdRegistration['tnsThird'],
                'user' => $thirdUserId,
                'active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            Third::upsert(
                [$thirdData],
                ['tns_id'],
                ['nit', 'name', 'user', 'active', 'updated_at']
            );
            $thirdId = Third::where('nit', $thirdData['nit'])->value('id');
            $thirdRole = SPRole::where('name', 'Tercero')->first();
            $thirdUserQuery->syncRoles([$thirdRole]);
            $query = $this->thirdRegistration::create([
                'nit' => $thirdRegistration['nit'],
                'email' => $thirdRegistration['email'],
                'status' => 'I',
                'user' =>  $userId,
                'third' => $thirdId
            ]);
            $thirdRegistrationId = $query->id;
            $thirdCheks = collect(array_unique($thirdRegistration['thirdChecks']))->map(fn($value) => [
                'third_registration' => $thirdRegistrationId,
                'third_check' => $value,
                'created_at' => NOW(),
            ])->toArray();
            ThirdCheckThirdRegistration::insert($thirdCheks);
            $thirdTypes = collect(array_unique($thirdRegistration['thirdTypes']))->map(fn($value) => [
                'third_registration' => $thirdRegistrationId,
                'third_type' => $value,
                'created_at' => NOW(),
            ])->toArray();
            ThirdTypeThirdRegistration::insert($thirdTypes);
            $auditors = collect(array_unique($thirdRegistration['auditors']))->map(fn($value) => [
                'third_registration' => $thirdRegistrationId,
                'auditor' => $value,
                'created_at' => NOW(),
            ])->toArray();
            AuditorThirdRegistration::insert($auditors);
            $supports = collect(array_unique($thirdRegistration['supports']))->map(fn($value) => [
                'third_registration' => $thirdRegistrationId,
                'support' => $value,
                'created_at' => NOW(),
            ])->toArray();
            SupportThirdRegistration::insert($supports);
            $forms = collect(array_unique($thirdRegistration['forms']))->map(fn($value) => [
                'third_registration' => $thirdRegistrationId,
                'form' => $value,
                'created_at' => NOW(),
            ])->toArray();
            FormThirdRegistration::insert($forms);
            $this->sendCustomHtmlEmail(
                recipient: $thirdRegistration['email'],
                subject: config('envvars.mail_subject'),
                data: ['existsUser' => $existsUser],
                bladeView: 'emails.thirdRegistration',
            );
            DB::commit();
            return response()->json([
                'message' => [
                    [
                        'text' => 'Alta de tercero registrada con éxito',
                        'detail' => null
                    ]
                ]
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof CustomException) {
                $textMessage = $e->getMessage();
                $textDetail = $e->getDetail();
            } else {
                $textMessage = 'Advertencia al registrar el alta de tercero';
                $textDetail = 'Si este problema persiste, contacte con un administrador';
            }
            return response()->json([
                'message' => [
                    [
                        'text' => $textMessage,
                        'detail' => $textDetail,
                        'error' => $e->getMessage(),
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function update(array $thirdRegistration, int $id){
        try {
            $validation = $this->validate($this->validator, $thirdRegistration, $id, 'actualizar', 'alta de tercero', null);
            if ($validation['success'] === false) {
                return response()->json([
                    'message' => $validation['message']
                ], Response::HTTP_BAD_REQUEST);
            }
            $sql = $this->thirdRegistration::find($id);
            if(!empty($sql)) {
                $status = $sql->status;
                if (in_array($status, ['C', 'A'])) {
                    $textMessage = 'No se permite anular el registro';
                    $textDetail = 'El alta de tercero se encuentra en un estado '.($status === 'A' ? 'aprobado' : 'anulado');
                    return response()->json([
                        'message' => [
                            [
                                'text' => $textMessage,
                                'detail' => $textDetail
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                DB::beginTransaction(); 
                $thirdCheks = collect(array_unique($thirdRegistration['thirdChecks']))->map(fn($value) => [
                    'third_registration' => $id,
                    'third_check' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                ThirdCheckThirdRegistration::where('third_registration', $id)->delete();
                ThirdCheckThirdRegistration::insert($thirdCheks);
                $thirdTypes = collect(array_unique($thirdRegistration['thirdTypes']))->map(fn($value) => [
                    'third_registration' => $id,
                    'third_type' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                ThirdTypeThirdRegistration::where('third_registration', $id)->delete();
                ThirdTypeThirdRegistration::insert($thirdTypes);
                $auditors = collect(array_unique($thirdRegistration['auditors']))->map(fn($value) => [
                    'third_registration' => $id,
                    'auditor' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                AuditorThirdRegistration::where('third_registration', $id)->delete();
                AuditorThirdRegistration::insert($auditors);
                $supports = collect(array_unique($thirdRegistration['supports']))->map(fn($value) => [
                    'third_registration' => $id,
                    'support' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                SupportThirdRegistration::where('third_registration', $id)->delete();
                SupportThirdRegistration::insert($supports);
                $forms = collect(array_unique($thirdRegistration['forms']))->map(fn($value) => [
                    'third_registration' => $id,
                    'form' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                FormThirdRegistration::where('third_registration', $id)->delete();
                FormThirdRegistration::insert($forms);
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Alta de tercero actualizada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el alta de tercero',
                            'detail' => 'El alta de tercero no existe'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => [
                    [
                        'text' => 'Advertencia al actualizar el alta de tercero',
                        'detail' => 'Si este problema persiste, contacte con un administrador',
                        'error' => $e->getMessage()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function delete(int $id){   
        try {
            $sql = $this->thirdRegistration::find($id);
            if(!empty($sql)) {
                $status = $sql->status;
                if (in_array($status, ['C', 'A'])) {
                    $textMessage = 'No se permite anular el registro';
                    $textDetail = 'El alta de tercero se encuentra en un estado '.($status === 'A' ? 'aprobado' : 'anulado');
                    return response()->json([
                        'message' => [
                            [
                                'text' => $textMessage,
                                'detail' => $textDetail
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                DB::beginTransaction();
                AuditorThirdRegistration::where('third_registration', $id)->delete();
                ThirdTypeThirdRegistration::where('third_registration', $id)->delete();
                ThirdCheckThirdRegistration::where('third_registration', $id)->delete();
                FormThirdRegistration::where('third_registration', $id)->delete();
                SupportThirdRegistration::where('third_registration', $id)->delete();
                FormThirdRegistrationValue::where('third_registration', $id)->delete();
                SupportThirdRegistrationValue::where('third_registration', $id)->delete();
                $sql->delete();
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Alta de tercero eliminada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al eliminar el alta de tercero',
                            'detail' => 'El alta de tercero no existe'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e->getCode() !== "23000") {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al eliminar el alta de tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No se permite eliminar el tipo de tercero',
                            'detail' => 'El tipo de tercero se encuentra asociada a otro registro'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }

    function get(int $id){
        try {
            $sql = $this->thirdRegistration::from('third_registrations as tr')
            ->select(
                'tr.id as id',
                'tr.nit as nit',
                't.name as name',
                't.tns_id as tnsThird',
                'tr.email as email',
            )
            ->leftJoin('thirds as t', 'tr.third', 't.id')
            ->where('tr.id', $id)   
            ->first();
            if(!empty($sql)) {
                $sql->thirdTypes = $sql->thirdTypes()
                    ->pluck('third_types.id')
                    ->toArray();
                $sql->auditors = $sql->auditors()
                    ->pluck('auditors.id')
                    ->toArray();
                $sql->forms = $sql->forms()
                    ->pluck('forms.id')
                    ->toArray();
                $sql->supports = $sql->supports()
                    ->pluck('supports.id')
                    ->toArray();
                $sql->thirdChecks = $sql->thirdChecks()
                    ->pluck('third_checks.id')
                    ->toArray();
                return response()->json([
                    'data' => $sql
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'El tipo de tercero no existe',
                            'detail' => 'por favor recargue la página'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al buscar el tipo de tercero',
                        'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function cancel(int $id){
        try {
            $sql = $this->thirdRegistration::from('third_registrations as tr')
            ->where('tr.id', $id)   
            ->first();
            if(!empty($sql)) {
                $status = $sql->status;
                if (in_array($status, ['C', 'A'])) {
                    $textMessage = 'No se permite anular el registro';
                    $textDetail = 'El alta de tercero se encuentra en un estado '.($status === 'A' ? 'aprobado' : 'anulado');
                    return response()->json([
                        'message' => [
                            [
                                'text' => $textMessage,
                                'detail' => $textDetail
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    $sql->status = 'C';
                    $sql->save();
                    $creatorEmail = $sql->user
                        ? User::where('id', $sql->user)->value('email')
                        : null;
                    $recipients = array_values(array_unique(array_filter([
                        $sql->email,
                        $creatorEmail,
                    ], fn($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))));
                    $thirdName = Third::where('id', $sql->third)->value('name') ?: '';
                    foreach ($recipients as $recipient) {
                        $this->sendCustomHtmlEmail(
                            recipient: $recipient,
                            subject: 'Proceso de registro de tercero cancelado',
                            data: [
                                'status' => 'C',
                                'nit' => $sql->nit,
                                'thirdName' => $thirdName,
                                'observation' => null,
                            ],
                            bladeView: 'emails.thirdRegistrationStatus',
                        );
                    }
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Registro anulado con éxito',
                                'detail' => ''
                            ]
                        ]
                    ], Response::HTTP_OK);
                }
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'El alta de tercero no existe',
                            'detail' => 'por favor recargue la página'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al buscar el alta de tercero',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function sendEmail(int $id){
        try {
            $sql = $this->thirdRegistration::from('third_registrations as tr')
            ->where('tr.id', $id)   
            ->first();
            if(!empty($sql)) {
                $status = $sql->status;
                if (in_array($status, ['C', 'A'])) {
                    $textMessage = 'No se permite enviar correo';
                    $textDetail = 'El alta de tercero se encuentra en un estado '.($status === 'A' ? 'aprobado' : 'anulado');
                    return response()->json([
                        'message' => [
                            [
                                'text' => $textMessage,
                                'detail' => $textDetail
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    if($sql->status === 'R') {
                        $sql->status = 'I';
                        $sql->save();
                    }
                    $emailData =  [
                        'userName' => '',
                        'userCode' => $sql->code,
                        'existsUser' => false,
                    ];
                    $this->sendCustomHtmlEmail(
                        recipient: $sql['email'],
                        subject: config('envvars.mail_subject'),
                        data: $emailData,
                        bladeView: 'emails.thirdRegistration',
                    );
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Correo electrónico enviado',
                                'detail' => ''
                            ]
                        ]
                    ], Response::HTTP_OK);
                }
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'El alta de tercero no existe',
                            'detail' => 'por favor recargue la página'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al enviar el correo',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
?>