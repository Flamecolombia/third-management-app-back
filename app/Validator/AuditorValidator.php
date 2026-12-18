<?php
namespace App\Validator;

use Illuminate\Support\Facades\Validator;

class AuditorValidator{

    private $data;

    public function validate($data, $id){
        $this->data = $data;
        $this->data['id'] = $id;
        $validator = Validator::make($this->data, $this->rules(), $this->messages());
        $validator->after(function ($validator) {
            $forms = $this->data['forms'] ?? [];
            $supports = $this->data['supports'] ?? [];
            $thirdChecks = $this->data['thirdChecks'] ?? [];
            if (count($forms) + count($supports) + count($thirdChecks) === 0) {
                $validator->errors()->add('forms', 'Debe asignar al menos un formulario, soporte o chequeo');
            }
        });
        return $validator;
    }

    private function rules(){
        return[
            'user' => 'required|integer|exists:users,id|unique:auditors,user,'.$this->data['id'],
            'supports' => 'present|array',
            'supports.*' => 'integer|exists:supports,id',
            'forms' => 'present|array',
            'forms.*' => 'integer|exists:forms,id',
            'thirdChecks' => 'present|array',
            'thirdChecks.*' => 'integer|exists:third_checks,id',
            'observation' => 'nullable|string|max:600',
            'active' => 'required|boolean',
        ];
    }

    private function messages(){
        return [
            'user.required' => 'Debe seleccionar un usuario',
            'user.unique' => 'Ya existe un auditor con este usuario',
            'user.integer' => 'El usuario ingresado no tiene un tipo de dato válido',
            'user.exists' => 'El usuario ingresado no existe',
            'supports.array' => 'Los soportes deben corresponder a una lista válida',
            'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
            'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
            'forms.array' => 'Los formularios deben corresponder a una lista válida',
            'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
            'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido',
            'thirdChecks.array' => 'Los chequeos deben corresponder a una lista válida',
            'thirdChecks.*.exists' => 'Uno o mas de los chequeos ingresados, no existe',
            'thirdChecks.*.integer' => 'Uno o mas de los chequeos ingresados, tienen un tipo de dato inválido',
            'observation.string' => 'La observación no es una cadena válida',
            'observation.max' => 'La observación debe tener un máximo de 600 caracteres',
            'active.required' => 'Debe indicar si el auditor se encuentra activo o inactivo',
            'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el auditor se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
        ];
    }
}
