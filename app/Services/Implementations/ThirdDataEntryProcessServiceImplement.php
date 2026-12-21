<?php
namespace App\Services\Implementations;
use App\Services\Interfaces\ThirdDataEntryProcessServiceInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Models\{
    Auditor,
    Form,
    FormDatabaseTableColumn,
    FormThirdRegistrationValue,
    Support,
    SupportThirdRegistrationValue,
    ThirdCheck,
    ThirdChecksThirdRegistrationCheked,
    ThirdChecksThirdRegistrationsAudit,
    ThirdDataAuditReview,
    ThirdRegistration,
    User
};
use App\Traits\{
    Commons,
    ThirdUtils,
    SendEmail,
};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ThirdDataEntryProcessServiceImplement implements ThirdDataEntryProcessServiceInterface {

    use Commons, ThirdUtils, SendEmail;

    private $thirdRegistration;

    function __construct(){
        $this->thirdRegistration = new ThirdRegistration;
    }

    function list () {
        try {
            $userId = Auth::guard('api')->id();
            $sql = $this->thirdRegistration::from('third_registrations as tr')
            ->select(
                'tr.id as id',
                'tr.code as code',
                'tr.status as statusCode',
                DB::Raw('CASE
                    WHEN tr.status = "R" THEN "REGISTRADO"
                    WHEN tr.status = "I" THEN "INICIADO"
                    WHEN tr.status = "PA" THEN "PENDIENTE DE AUDITORÍA"
                    WHEN tr.status = "EA" THEN "EN REVISIÓN"
                    WHEN tr.status = "O" THEN "OBSERVADO"
                    WHEN tr.status = "A" THEN "APROBADO"
                    WHEN tr.status = "C" THEN "CANCELADO"
                END AS status'),
                DB::Raw('DATE_FORMAT(tr.created_at, "%d/%m/%Y") as date'),
            )
            ->join('thirds as t', 'tr.third', 't.id')
            ->whereNotIn('tr.status', ['R', 'C'])
            ->where('t.user', $userId)
            ->orderBy('tr.created_at', 'desc')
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
                            'detail' => 'Aún no tiene ningun registro de terceros a su nombre'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al cargar las solicitudes',
                        'detail' => 'intente recargando la página'.$e->getMessage()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

    }

    function get(int $id){
        try {
            $processData = $this->thirdRegistration::from('third_registrations as tr')
            ->select(
                'tr.id as id',
                't.tns_id as tnsThird',
                'tr.nit as nit',
                'tr.status as status',
            )
            ->where('tr.id', $id)
            ->join('thirds as t', 'tr.third', 't.id')
            ->first();
            if (!empty($processData)) {
                $nit = $processData->nit;
                $status = $processData->status;
                $processId = $processData->id;
                $processTnsThird = $processData->tnsThird;
                $thirdChecks = ThirdCheck::from('third_checks as tc')
                ->with(['forms:id', 'supports:id'])
                ->select(
                    'tc.id',
                    'tc.caption',
                    'tc.document',
                    'tc.required',
                )
                ->join('third_checks_third_registrations as tctr', 'tc.id', 'tctr.third_check')
                ->where('tctr.third_registration', $processId)
                ->get()
                ->map(function ($record) {
                    return [
                        'id' => $record->id,
                        'caption' => $record->caption,
                        'document' => $record->document,
                        'required' => $record->required,
                        'forms' => $record->forms()->pluck('forms.id')->toArray(),
                        'supports' => $record->supports()->pluck('supports.id')->toArray(),
                    ];
                });

                $forms = Form::from('forms as f')
                ->select(
                    'f.id',
                    'f.name',
                )
                ->join('forms_third_registrations as ftr', 'f.id', 'ftr.form')
                ->where('ftr.third_registration', $processId)
                ->orderBy('order', 'asc')
                ->get();

                $formData = [];

                if($forms->isNotEmpty()) {
                    $formData = FormThirdRegistrationValue::select(
                        'form',
                        'data'
                    )
                    ->where('third_registration', $processId)
                    ->get()
                    ->toArray();

                    $formData = array_map(
                        fn($data) => json_decode($data, true),
                        array_column($formData, 'data', 'form')
                    );

                    if($processTnsThird !== null) {
                        $formIds = $forms->pluck('id');

                        $queryFormTables = FormDatabaseTableColumn::from('forms_database_table_columns as fdtc')
                        ->select(
                            'fdtc.form as formId',
                            'dtc.column_name as columnName',
                            'dtc.connection as connection',
                            'dtc.third_key as thirdKey',
                            'dtc.table_name as tableName',
                            'fdtc.element as element'
                        )
                        ->join('database_table_columns as dtc', 'fdtc.database_table_column', 'dtc.id')
                        ->whereIn('fdtc.form', $formIds)
                        ->get()
                        ->groupBy('formId');

                        foreach($forms as $form) {
                            $formId = $form->id;
                            $configuredColumnElement = isset($queryFormTables[$formId]) ? $queryFormTables[$formId]->pluck('element')->toArray() : [];
                            if(count($configuredColumnElement) > 0) {
                                $currentsFormDatas = isset($formData[$formId]) ? $formData[$formId] : [];
                                $keysToGetFromTns = array_values(array_diff(
                                    $configuredColumnElement,
                                    array_keys($currentsFormDatas)
                                ));
                                if(count($keysToGetFromTns) > 0) {
                                    $newTnsData = $this->fillFormDatas($processTnsThird, $formId, $keysToGetFromTns);
                                    $formDataById = isset($formData[$formId]) ? $formData[$formId] : [];
                                    $formDataById = array_merge($formDataById, $newTnsData);
                                    $formData[$formId] = $formDataById;
                                } 
                            } 
                        }
                    }
                }

                $supports = Support::from('supports as s')
                ->select(
                    's.id',
                    's.name',
                    's.allowed_extensions as allowedExtensions',
                    's.max_size as maxSize',
                    's.has_issue_date as hasIssueDate',
                    's.has_expiration_date as hasExpirationDate'
                )
                ->join('supports_third_registrations as str', 's.id', 'str.support')
                ->where('str.third_registration', $processId)
                ->get();

                $supportData = [];

                if($supports->isNotEmpty()) {   
                    $supportData = SupportThirdRegistrationValue::select(
                        'support',
                        'file',
                        DB::Raw('DATE_FORMAT(issue_date, "%d/%m/%Y") as issueDate'),
                        DB::Raw('DATE_FORMAT(expiration_date, "%d/%m/%Y") as expirationDate'),
                    )
                    ->where('third_registration', $processId)
                    ->get();
                }

                $thirdCheckedChecks = ThirdChecksThirdRegistrationCheked::select(
                    'third_check'
                )
                ->where('third_registration', $processId)
                ->get()
                ->pluck('third_check')
                ->toArray();

                $data = [
                    'id' => $processId,
                    'forms' => $forms,
                    'supports' => $supports,
                    'thirdChecks' => $thirdChecks,
                    'thirdCheckedChecks' => $thirdCheckedChecks,
                    'formValues' => (object) ($formData ?? []),
                    'supportValues' => $supportData ?? [],
                    'nit' => $nit,
                    'status' => $status,
                    'auditObservations' => $this->latestObservations($processId),
                ];
                return response()->json([
                    'data' => $data
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No se encontro un proceso para el que deba diligenciar datos',
                            'detail' => 'Posiblemente el proceso de cancelo o esta en auditoría'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al cargar los datos',
                        'detail' => 'intente recargando la página',
                        'error' => $e->getMessage().' '.$e->getLine()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function update(array $data, string $ip){
        try {
            $id = $data['id'];
            $sql = $this->thirdRegistration::from('third_registrations')->find($id);
            if(!empty($sql)) {
                // Solo se puede modificar la información en estado Iniciado u Observado.
                if (!in_array($sql->status, ['I', 'O'])) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'La información no puede modificarse en este momento',
                                'detail' => 'El alta se encuentra en revisión de auditoría o ya fue finalizada'
                            ]
                        ]
                    ], Response::HTTP_BAD_REQUEST);
                }
                $nit = $sql->nit;
                $code = $sql->code;
                $userId = Auth::guard('api')->id();
                $coverageError = $this->missingAuditCoverage($id);
                if ($coverageError) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se puede enviar a auditoría',
                                'detail' => $coverageError
                            ]
                        ]
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $sql->status = 'PA';
                $sql->save();
                $checkedChecksArray = Str::isJson($data['acceptedChecks']) ? json_decode($data['acceptedChecks']) : [];
                $checkedChecks = collect(array_unique($checkedChecksArray))->map(fn($value) => [
                    'third_registration' => $id,
                    'third_check' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                ThirdChecksThirdRegistrationCheked::where('third_registration', $id)->delete();
                ThirdChecksThirdRegistrationCheked::insert($checkedChecks);
                ////audit checked checks
                foreach ($checkedChecks as &$value) {
                    $value['ip'] = $ip;
                    $value['user'] = $userId;
                }
                ThirdChecksThirdRegistrationsAudit::insert($checkedChecks);
                $formValuesArray = Str::isJson($data['formValues']) ? json_decode($data['formValues'], true) : [];
                $formValues = collect($formValuesArray)->map(fn($value, $key) => [
                    'third_registration' => $id,
                    'form' => $key,
                    'data' => json_encode($value),
                    'created_at' => NOW(),
                ])->toArray();
                FormThirdRegistrationValue::where('third_registration', $id)->delete();
                FormThirdRegistrationValue::insert($formValues);
                $supportValues = $data['supportValues'];
                $supportValuesArray = [];
                foreach($supportValues as $value) {
                    $file = $value['file'];
                    $filePath = $file;
                    if ($file instanceof UploadedFile) {
                        $extension = $file->getClientOriginalExtension();
                        $filePath = 'THIRD_SUPPORTS/'.$nit.'/'.md5(Str::uuid()).'.'.$extension;
                        Storage::disk(config('envvars.external_files_disk_name'))->putFileAs($file, $filePath);
                    }
                    $supportValuesArray[] = [
                        'third_registration' => $id,
                        'support' => $value['support'],
                        'file' => $filePath,
                        'issue_date' => $value['issueDate'],
                        'expiration_date' => $value['expirationDate'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                SupportThirdRegistrationValue::where('third_registration', $id)->delete();
                SupportThirdRegistrationValue::insert($supportValuesArray);
                //send email
                $auditorSupports = User::from('users as u')
                    ->select('u.email')
                    ->join('auditors as a', 'u.id', 'a.user')
                    ->join('supports_auditors as sa', 'a.id', 'sa.auditor')
                    ->join('supports_third_registrations as str', 'sa.support', 'str.support')
                    ->where('str.third_registration', $id)
                    ->where('a.active', 1)
                    ->where('u.active', 1)
                    ->whereNotNull('u.email')
                    ->where('u.email', '!=', '');

                $auditorForms = User::from('users as u')
                    ->select('u.email')
                    ->join('auditors as a', 'u.id', 'a.user')
                    ->join('forms_auditors as fa', 'a.id', 'fa.auditor')
                    ->join('forms_third_registrations as ftr', 'fa.form', 'ftr.form')
                    ->where('ftr.third_registration', $id)
                    ->where('a.active', 1)
                    ->where('u.active', 1)
                    ->whereNotNull('u.email')
                    ->where('u.email', '!=', '');

                $auditorChecks = User::from('users as u')
                    ->select('u.email')
                    ->join('auditors as a', 'u.id', 'a.user')
                    ->join('third_checks_auditors as tca', 'a.id', 'tca.auditor')
                    ->join('third_checks_third_registrations as tctr', 'tca.third_check', 'tctr.third_check')
                    ->where('tctr.third_registration', $id)
                    ->where('a.active', 1)
                    ->where('u.active', 1)
                    ->whereNotNull('u.email')
                    ->where('u.email', '!=', '');

                $auditorEmails = $auditorSupports
                    ->union($auditorForms)
                    ->union($auditorChecks)
                    ->get()
                    ->pluck('email')
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();

                $recipients = array_map(function ($email) use ($code) {
                    return [
                        'email' => $email,
                        'data' => [
                            'thirdRegistrationCode' => $code,
                        ],
                    ];
                }, $auditorEmails);

                $this->sendCustomHtmlEmails(
                    recipients: $recipients,
                    subject: 'Solicitud de auditoría de información',
                    bladeView: 'emails.thirdRegistrationAudit',
                );

                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Datos almacenados exitosamente',
                            'detail' => ''
                        ]
                    ]
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No se encontro el registro',
                            'detail' => 'El registro de tercero no existe'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => [
                    [
                        'text' => 'No se pudo guardar la información del proceso',
                        'detail' => 'intente recargando la página',
                        'error' => $e->getMessage().' '.$e->getLine()
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function latestObservations(int $registrationId): array {
        if (!\Illuminate\Support\Facades\Schema::hasTable('third_data_audit_reviews')) {
            return [];
        }
        $reviews = ThirdDataAuditReview::from('third_data_audit_reviews as r')
            ->join('users as u', 'r.user', 'u.id')
            ->leftJoin('forms as f', function ($join) {
                $join->on('f.id', '=', 'r.item_id')->where('r.item_type', '=', 'form');
            })
            ->leftJoin('supports as s', function ($join) {
                $join->on('s.id', '=', 'r.item_id')->where('r.item_type', '=', 'support');
            })
            ->leftJoin('third_checks as c', function ($join) {
                $join->on('c.id', '=', 'r.item_id')->where('r.item_type', '=', 'check');
            })
            ->where('r.third_registration', $registrationId)
            ->orderByDesc('r.id')
            ->select(
                'r.item_type',
                'r.item_id',
                'r.decision',
                'r.observation',
                'u.name as user',
                DB::raw('COALESCE(f.name, s.name, c.name) as itemName'),
                DB::raw('DATE_FORMAT(r.created_at, "%d/%m/%Y %H:%i") as date')
            )
            ->get();
        $typeLabels = [
            'form' => 'Formulario',
            'support' => 'Soporte',
            'check' => 'Chequeo',
        ];
        $latest = [];
        foreach ($reviews as $review) {
            $key = $review->item_type.'-'.$review->item_id;
            if (!isset($latest[$key]) && $review->decision === 'O') {
                $latest[$key] = [
                    'itemType' => $review->item_type,
                    'itemTypeLabel' => $typeLabels[$review->item_type] ?? 'Ítem',
                    'itemId' => $review->item_id,
                    'itemName' => $review->itemName,
                    'observation' => $review->observation,
                    'date' => $review->date,
                    'user' => $review->user,
                ];
            } elseif (!isset($latest[$key])) {
                $latest[$key] = null;
            }
        }
        return array_values(array_filter($latest));
    }

    private function missingAuditCoverage(int $registrationId): ?string {
        $missing = [];
        $forms = DB::table('forms_third_registrations as ftr')
            ->join('forms as f', 'ftr.form', 'f.id')
            ->where('ftr.third_registration', $registrationId)
            ->select('f.id', 'f.name')
            ->get();
        foreach ($forms as $form) {
            $covered = DB::table('forms_auditors as fa')
                ->join('auditors as a', 'fa.auditor', 'a.id')
                ->join('users as u', 'a.user', 'u.id')
                ->where('fa.form', $form->id)
                ->where('a.active', 1)
                ->where('u.active', 1)
                ->exists();
            if (!$covered) {
                $missing[] = 'formulario '.$form->name;
            }
        }
        $supports = DB::table('supports_third_registrations as str')
            ->join('supports as s', 'str.support', 's.id')
            ->where('str.third_registration', $registrationId)
            ->select('s.id', 's.name')
            ->get();
        foreach ($supports as $support) {
            $covered = DB::table('supports_auditors as sa')
                ->join('auditors as a', 'sa.auditor', 'a.id')
                ->join('users as u', 'a.user', 'u.id')
                ->where('sa.support', $support->id)
                ->where('a.active', 1)
                ->where('u.active', 1)
                ->exists();
            if (!$covered) {
                $missing[] = 'soporte '.$support->name;
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('third_checks_auditors')) {
            $checks = DB::table('third_checks_third_registrations as tctr')
                ->join('third_checks as tc', 'tctr.third_check', 'tc.id')
                ->where('tctr.third_registration', $registrationId)
                ->select('tc.id', 'tc.name')
                ->get();
            foreach ($checks as $check) {
                $covered = DB::table('third_checks_auditors as tca')
                    ->join('auditors as a', 'tca.auditor', 'a.id')
                    ->join('users as u', 'a.user', 'u.id')
                    ->where('tca.third_check', $check->id)
                    ->where('a.active', 1)
                    ->where('u.active', 1)
                    ->exists();
                if (!$covered) {
                    $missing[] = 'chequeo '.$check->name;
                }
            }
        }
        if (count($missing) === 0) {
            return null;
        }
        return 'No hay un auditor activo que pueda revisar: '.implode(', ', $missing);
    }

    function downloadFile(string $url){
        try {
            if (!Storage::disk(config('envvars.external_files_disk_name'))->exists($url)) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al descargar el soporte',
                            'detail' => 'El soporte que intenta descargar no existe'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
            return Storage::disk(config('envvars.external_files_disk_name'))->response($url);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al descargar el soporte',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
?>