<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\ThirdDataEntryProcessServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{
        FormThirdRegistrationValue,
        Support,
        SupportThirdRegistrationValue,
        ThirdCheck,
    ThirdChecksThirdRegistrationCheked,
    ThirdRegistration
    };
    use App\Traits\{
        Commons,
        ThirdUtils
    };
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

    class ThirdDataEntryProcessServiceImplement implements ThirdDataEntryProcessServiceInterface {

        use Commons, ThirdUtils;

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
                    ->with([
                        'forms:id,name',
                        'supports:id,name,allowed_extensions as allowedExtensions,max_size as maxSize'
                    ])
                    ->select(
                        'tc.id',
                        'tc.caption',
                        'tc.document',
                        'tc.required',
                    )
                    ->join('third_checks_third_registrations as tctr', 'tc.id', 'tctr.third_check')
                    ->where('tctr.third_registration', $processId)
                    ->get();

                    $thirdCheckSupports = $thirdChecks
                    ->flatMap(fn($item) => $item->supports->pluck('id'))
                    ->unique()
                    ->values()
                    ->toArray();

                    $thirdCheckForms = $thirdChecks
                    ->flatMap(fn($item) => $item->forms->pluck('id'))
                    ->unique()
                    ->values()
                    ->toArray();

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
                    ->whereNotIn('s.id', $thirdCheckSupports)
                    ->get();

                    $forms = Support::from('forms as f')
                    ->select(
                        'f.id',
                        'f.name',
                    )
                    ->join('forms_third_registrations as ftr', 'f.id', 'ftr.form')
                    ->where('ftr.third_registration', $processId)
                    ->whereNotIn('f.id', $thirdCheckForms)
                    ->get();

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

                    if($processTnsThird !== null && count($formData) === 0) {
                        $formData = $this->fillFormDatas($forms, $processTnsThird);
                    }

                    $supportData = SupportThirdRegistrationValue::select(
                        'support',
                        'file',
                        DB::Raw('DATE_FORMAT(issue_date, "%d/%m/%Y") as issueDate'),
                        DB::Raw('DATE_FORMAT(expiration_date, "%d/%m/%Y") as expirationDate'),
                    )
                    ->where('third_registration', $processId)
                    ->get();

                    $data = [
                        'id' => $processId,
                        'forms' => $forms,
                        'supports' => $supports,
                        'thirdChecks' => $thirdChecks,
                        'formValues' => (object) ($formData ?? []),
                        'supportValues' => $supportData ?? [],
                        'nit' => $nit,
                        'status' => $status,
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
                            'text' => 'Se ha presentado un error al cargar los terceros',
                            'detail' => 'intente recargando la página'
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
                    $nit = $sql->nit;
                    DB::beginTransaction();
                    $checkedChecksArray = Str::isJson($data['acceptedChecks']) ? json_decode($data['acceptedChecks']) : [];
                    $checkedChecks = collect(array_unique($checkedChecksArray))->map(fn($value) => [
                        'third_registration' => $id,
                        'third_check' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    ThirdChecksThirdRegistrationCheked::where('third_registration', $id)->delete();
                    ThirdChecksThirdRegistrationCheked::insert($checkedChecks);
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
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>