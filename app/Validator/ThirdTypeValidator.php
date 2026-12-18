<?php
    namespace App\Validator;
    use Illuminate\Support\Facades\Validator;

    class ThirdTypeValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'name' => 'required|min:4|max:40|unique:third_types,name,'.$this->data['id'],
                'active' => 'required|boolean',
                'auditors' => 'present|array',
                'auditors.*' => 'integer|exists:auditors,id',
                'thirdChecks' => 'present|array',
                'thirdChecks.*' => 'integer|exists:third_checks,id',
                'forms' => 'present|array',
                'forms.*' => 'integer|exists:forms,id',
                'supports' => 'present|array',
                'supports.*' => 'integer|exists:supports,id',
                'tnsThirdTypeColumns' => 'required|array|min:1',
                'tnsThirdTypeColumns.*' => 'integer|exists:tns_third_type_columns,id',
            ];
        }

        private function messages(){
            return [
                'name.required' => 'El nombre es requerido',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe',               
                'name.min' => 'El nombre debe tener un mínimo de 4 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 40 caracteres',
                'auditors.array' => 'Los auditores deben corresponder a una lista válida',
                'auditors.*.integer' => 'Uno o mas de los auditores ingresados, tienen un tipo de dato inválido',
                'auditors.*.exists' => 'Uno o mas de los auditores ingresados, no existe',
                'thirdChecks.required' => 'Los chequeos de terceroson requeridos',
                'thirdChecks.array' => 'Los chequeos de tercero deben corresponder a una lista válida',
                'thirdChecks.*.integer' => 'Uno o mas de los chequeos de tercero ingresados, tienen un tipo de dato inválido',
                'thirdChecks.*.exists' => 'Uno o mas de los chequeos de tercero ingresados, no existe',
                'forms.array' => 'Los formularios deben corresponder a una lista válida',
                'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido',
                'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
                'supports.array' => 'Los soportes deben corresponder a una lista válida',
                'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
                'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
                'tnsThirdTypeColumns.required' => 'Los tipos de tercero TNS son requeridos',
                'tnsThirdTypeColumns.array' => 'Los tipos de tercero TNS deben corresponder a una lista válida',
                'tnsThirdTypeColumns.*.integer' => 'Uno o mas de los tipos de tercero TNS ingresados, tienen un tipo de dato inválido',
                'tnsThirdTypeColumns.*.exists' => 'Uno o mas de los tipos de tercero TNS ingresados, no existe',
                'active.required' => 'Debe indicar si el tipo de tercero se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el tipo de tercero se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
            ];
        }
    }
?>