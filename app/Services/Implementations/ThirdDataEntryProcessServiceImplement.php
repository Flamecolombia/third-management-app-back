<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\ThirdDataEntryProcessServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{FormThirdRegistrationValue, Support, SupportThirdRegistrationValue, ThirdCheck, ThirdRegistration };
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    
    class ThirdDataEntryProcessServiceImplement implements ThirdDataEntryProcessServiceInterface {

        use Commons;

        private $thirdRegistration;

        function __construct(){
            $this->thirdRegistration = new ThirdRegistration;
        }    

        function getData(string $nit, string $code){
            try {
                $processId = ThirdRegistration::where('nit', $nit)
                ->where('code', $code)
                ->value('id');
                if (!empty($processId)) {
                    $thirdChecks = ThirdCheck::from('third_checks as tc')
                    ->with([
                        'forms:id,name',
                        'supports:id,name,allowed_extensions as allowedExtensions,max_size as maxSize'
                    ])
                    ->select(
                        'tc.id',
                        'tc.caption',
                        'tc.document'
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
                    ->first();

                    $supportData = SupportThirdRegistrationValue::select(
                        'support',
                        'file',
                        'expiration_date as expirationDate'
                    )
                    ->where('third_registration', $processId)
                    ->first();

                    $data = [
                        'forms' => $forms,
                        'supports' => $supports,
                        'thirdChecks' => $thirdChecks,
                        'formValues' => $formData ?? [],
                        'supportValues' => $supportData ?? [],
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
                            'detail' => 'intente recargando la página'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>