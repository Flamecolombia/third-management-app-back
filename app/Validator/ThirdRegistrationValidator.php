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
                'thirdTypes' => 'required|array|min:1',
                'thirdTypes.*' => 'integer|exists:third_types,id',
                'supports' => 'required|array|min:1',
                'supports.*' => 'integer|exists:supports,id',
                'forms' => 'required|array|min:1',
                'forms.*' => 'integer|exists:forms,id',
                'thirdChecks' => 'required|array|min:1',
                'thirdChecks.*' => 'integer|exists:third_checks,id',
                'auditGroups' => 'required|array|min:1',
                'auditGroups.*' => 'integer|exists:audit_groups,id',
            ];
        }

        private function messages(){
            return [
                'nit.required' => 'El NIT es requerido',
                'nit.min' => 'El NIT debe tener un mínimo de 4 caracteres',
                'nit.max' => 'El NIT debe tener un máximo de 150 caracteres',
                'email.required' => 'El correo electrónico es requerido',
                'email.email' => 'El correo electrónico debe tener un formato válido',
                'email.min' => 'El correo electrónico debe tener un mínimo de 3 caracteres',
                'email.max' => 'El correo electrónico debe tener un máximo de 200 caracteres',
                'thirdTypes.required' => 'Debe ingresar al menos un tipo de tercero',
                'thirdTypes.array' => 'Los tipos de tercero deben corresponder a una lista válida',
                'thirdTypes.*.exists' => 'Uno o mas de los tipos de tercero ingresados, no existe',
                'thirdTypes.*.integer' => 'Uno o mas de los tipoes de tecero ingresados, tienen un tipo de dato inválido',
                'supports.required' => 'Debe ingresar al menos un soporte',
                'supports.array' => 'Los soportes deben corresponder a una lista válida',
                'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
                'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
                'forms.required' => 'Debe ingresar al menos un formulario',
                'forms.array' => 'Los formularios deben corresponder a una lista válida',
                'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
                'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido',
                'thirdChecks.required' => 'Debe ingresar al menos un checkeo',
                'thirdChecks.array' => 'Los checkeos deben corresponder a una lista válida',
                'thirdChecks.*.integer' => 'Uno o mas de los checkeos ingresados, tienen un tipo de dato inválido',
                'thirdChecks.*.exists' => 'Uno o mas de los checkeos ingresados, no existe',
                'auditGroups.required' => 'Debe seleccioanr al menos un grupo de auditoría',
                'auditGroups.array' => 'Los grupos de auditoría deben corresponder a una lista válida',
                'auditGroups.*.exists' => 'Uno o mas de los grupos de auditoria ingresados, no existe',
                'auditGroups.*.integer' => 'Uno o mas de los grupos de auditoria, tienen un tipo de dato inválido',
            ];
        }
    }
?>