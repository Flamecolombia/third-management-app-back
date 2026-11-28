<?php
    namespace App\Traits;

use App\Models\Parametrization;
use Illuminate\Support\Facades\DB;

    trait Commons
    {
        public function validate($validator, $data, $id, $action, $model, $line) {
            $dataReturn = ['success' => true, 'message' => []];
            $validation = $validator->validate($data, $id);
            if ($validation->fails()) {
                $dataReturn['success'] = false;
                $message = [];
                foreach ($validation->errors()->get('*') as $item) {
                    $message[] = [
                            'text' => 'Advertencia al '.$action.' '.$model,
                            'detail' => $item[0].($line === null ? '' : (', en la línea '.$line.' del archivo'))
                        ];
                }
                $dataReturn['message'] = $message;
            }
            return $dataReturn;
        }

        public function getParameterValue(array $names) {
            $value = [];
            $data = Parametrization::select(
                'name',
                'type',
                DB::raw('IF(type = "S", string_value, json_value) as value')
            )
            ->whereIn('name', $names)
            ->get();
            foreach ($data as $item) {
                $value[$item->name] = $item->type === 'S' ? trim($item->value) : json_decode($item->value);
            }
            return $value;
        }
    }  
?>