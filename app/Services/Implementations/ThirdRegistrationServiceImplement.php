<?php
    namespace App\Services\Implementations;

use App\Exceptions\CustomException;
use App\Services\Interfaces\ThirdRegistrationServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Validator\ThirdRegistrationValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    use App\Models\{
        AuditGroupThirdRegistration,
        FormThirdRegistration,
        FormThirdType,
        SupportThirdRegistration,
        SupportThirdType,
        ThirdCheckThirdRegistration,
        ThirdRegistration,
        ThirdTypeThirdRegistration,
    };
    use App\Traits\SendEmail;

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
                    DB::Raw('CASE
                        WHEN tr.status = "R" THEN "REGISTRADO"
                        WHEN tr.status = "I" THEN "INICIADO"
                        WHEN tr.status = "PA" THEN "PENDIENTE DE AUDITORÍA"
                        WHEN tr.status = "O" THEN "OBSERVADO"
                        WHEN tr.status = "A" THEN "APROBADO"
                        WHEN tr.status = "C" THEN "CANCELADO"
                    END AS status'),
                )
                ->when($getSpecific === 1, function ($query) use ($thirdRegistration) {
                    return $query->whereIn('tr.id', $thirdRegistration);
                })
                ->when($displayAll === 0  , function ($query) {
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
                $validation = $this->validate($this->validator, $thirdRegistration, null, 'registrar', 'alta de tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $query = $this->thirdRegistration::create([
                    'nit' => $thirdRegistration['nit'],
                    'email' => $thirdRegistration['email'],
                    'status' => $thirdRegistration['sendEmail'] ? 'I' : 'R',
                ]);
                $thirdRegistrationId = $query->id;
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
                $auditGroups = collect(array_unique($thirdRegistration['auditGroups']))->map(fn($value) => [
                    'third_registration' => $thirdRegistrationId,
                    'audit_group' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                AuditGroupThirdRegistration::insert($auditGroups);
                if($thirdRegistration['sendEmail'] === true) {
                    $registrationCode = $query->code;
                    $emailData =  [
                        'userName' => '',
                        'userCode' => $registrationCode,
                    ];
                    $sentStatus = $this->sendCustomHtmlEmail(
                        recipient: $thirdRegistration['email'],
                        subject: env('MAIL_SUBJECT'),
                        data: $emailData,
                        bladeView: 'emails.thirdRegistration',
                    );
                    if($sentStatus === false) {
                        throw new CustomException(
                            'No se pudo registrar el alta de tercero',
                            0,
                            'Falló el envío de correo electrónico'
                        );
                    }
                }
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
                            'detail' => $textDetail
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
                    DB::beginTransaction();
                    $sql->nit = $thirdRegistration['nit'];
                    $sql->email = $thirdRegistration['email'];
                    $sql->save();
                    SupportThirdRegistration::where('third_registration', $id)->delete();
                    FormThirdRegistration::where('third_registration', $id)->delete();
                    ThirdTypeThirdRegistration::where('third_registration', $id)->delete();
                    ThirdCheckThirdRegistration::where('third_registration', $id)->delete();
                    AuditGroupThirdRegistration::where('third_registration', $id)->delete();
                    $supports = collect(array_unique($thirdRegistration['supports']))->map(fn($value) => [
                        'third_registration' => $id,
                        'support' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    SupportThirdRegistration::insert($supports);
                    $forms = collect(array_unique($thirdRegistration['forms']))->map(fn($value) => [
                        'third_registration' => $id,
                        'form' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    FormThirdRegistration::insert($forms);
                    $thirdCheks = collect(array_unique($thirdRegistration['thirdChecks']))->map(fn($value) => [
                        'third_registration' => $id,
                        'third_check' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    ThirdCheckThirdRegistration::insert($thirdCheks);
                    $thirdTypes = collect(array_unique($thirdRegistration['thirdTypes']))->map(fn($value) => [
                        'third_registration' => $id,
                        'third_type' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    ThirdTypeThirdRegistration::insert($thirdTypes);
                    $auditGroups = collect(array_unique($thirdRegistration['auditGroups']))->map(fn($value) => [
                        'third_registration' => $id,
                        'audit_group' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    AuditGroupThirdRegistration::insert($auditGroups);
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tipo de tercero actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el tipo de tercero',
                                'detail' => 'El tipo de tercero no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el tipo de tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->thirdRegistration::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    SupportThirdRegistration::where('third_registration', $id)->delete();
                    FormThirdRegistration::where('third_registration', $id)->delete();
                    AuditGroupThirdRegistration::where('third_registration', $id)->delete();
                    ThirdTypeThirdRegistration::where('third_registration', $id)->delete();
                    ThirdCheckThirdRegistration::where('third_registration', $id)->delete();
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
                                'text' => 'Advertencia al eliminar el tipo de tercero',
                                'detail' => 'El tipo de tercero no existe'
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
                                'text' => 'Advertencia al eliminar el tipo de tercero',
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
                $sql = $this->thirdRegistration::select(
                    'id',
                    'nit',
                    'email',
                )
                ->where('id', $id)   
                ->first();
                if(!empty($sql)) {
                    $sql->supports = $sql->supports()
                        ->pluck('supports.id')
                        ->toArray();
                    $sql->forms = $sql->forms()
                        ->pluck('forms.id')
                        ->toArray();
                    $sql->thirdTypes = $sql->thirdTypes()
                        ->pluck('third_types.id')
                        ->toArray();
                    $sql->auditGroups = $sql->auditGroups()
                        ->pluck('audit_groups.id')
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
    }
?>