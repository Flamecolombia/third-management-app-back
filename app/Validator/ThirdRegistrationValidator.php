<?php
    namespace App\Validator;
    use Illuminate\Support\Facades\Validator;

    class ThirdRegistrationValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'nit' => 'required|min:4|max:150',
                'email' => 'required|email|min:3|max:200',
                'name' => 'required|min:4|max:200',
                'tnsThird' => 'nullable|integer|exists:'.config('envvars.tns_connection').'.TERCEROS,TERID',
                'thirdTypes' => 'required|array|min:1',
                'thirdTypes.*' => 'integer|exists:third_types,id',
                'auditors' => 'required|array|min:1',
                'auditors.*' => 'integer|exists:auditors,id',
                'thirdChecks' => 'required|array|min:1',
                'thirdChecks.*' => 'integer|exists:third_checks,id',
                'supports' => 'required|array|min:1',
                'supports.*' => 'integer|exists:supports,id',
                'forms' => 'required|array|min:1',
                'forms.*' => 'integer|exists:forms,id',
            ];
        }

        private function messages(){
            return [
                'nit.required' => 'El NIT es requerido',
                'nit.min' => 'El NIT debe tener un mínimo de 4 caracteres',
                'nit.max' => 'El NIT debe tener un máximo de 150 caracteres',
                'tnsThird.integer' => 'El tercero TNS ingresado, tiene un tipo de dato no válido',
                'tnsThird.exists' => 'El tercero TNS ingresado, no existe',
                'name.required' => 'El nombre es requerido',
                'name.min' => 'El nombre debe tener un mínimo de 4 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 200 caracteres',
                'email.required' => 'El correo electrónico es requerido',
                'email.email' => 'El correo electrónico debe tener un formato válido',
                'email.min' => 'El correo electrónico debe tener un mínimo de 3 caracteres',
                'email.max' => 'El correo electrónico debe tener un máximo de 200 caracteres',
                'supports.required' => 'Debe ingresar al menos un soporte',
                'supports.array' => 'Los soportes deben corresponder a una lista válida',
                'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
                'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
                'forms.required' => 'Debe ingresar al menos un formulario',
                'forms.array' => 'Los formularios deben corresponder a una lista válida',
                'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
                'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido',
                'thirdTypes.required' => 'Debe ingresar al menos un tipo de tercero',
                'thirdTypes.array' => 'Los tipos de tercero deben corresponder a una lista válida',
                'thirdTypes.*.exists' => 'Uno o mas de los tipos de tercero ingresados, no existe',
                'thirdTypes.*.integer' => 'Uno o mas de los tipoes de tecero ingresados, tienen un tipo de dato inválido',
                'auditors.required' => 'Debe ingresar al menos un auditor',
                'auditors.array' => 'Los auditores deben corresponder a una lista válida',
                'auditors.*.exists' => 'Uno o mas de los auditores ingresados, no existe',
                'auditors.*.integer' => 'Uno o mas de los auditores, tienen un tipo de dato inválido',
                'thirdChecks.required' => 'Debe ingresar al menos un chequeo',
                'thirdChecks.array' => 'Los chequeos deben corresponder a una lista válida',
                'thirdChecks.*.integer' => 'Uno o mas de los chequeos ingresados, tienen un tipo de dato inválido',
                'thirdChecks.*.exists' => 'Uno o mas de los chequeos ingresados, no existe',
            ];
        }
    }
?>