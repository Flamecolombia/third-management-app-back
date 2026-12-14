<?php
namespace App\Validator;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AuditorValidator{

    private $data;

    public function validate($data, $id){
        $this->data = $data;
        $this->data['id'] = $id;
        return Validator::make($this->data, $this->rules(), $this->messages());            
    }

    private function rules(){
        return[
            'user' => 'required|integer|exists:users,id|unique:auditors,user,'.$this->data['id'],
            'supports' => [
                'array',
                Rule::when(
                    count($this->data['forms']) === 0,
                    ['min:1']
                ),
            ],
            'supports.*' => 'integer|exists:supports,id',
            'forms' => [
                'array',
                Rule::when(
                    count($this->data['supports']) === 0,
                    ['min:1']
                ),
            ],
            'forms.*' => 'integer|exists:forms,id',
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
            'supports.required' => 'Debe ingresar al menos un soporte',
            'supports.array' => 'Los soportes deben corresponder a una lista válida',
            'supports.min' => 'Tiene que seleccionar soportes si no se asignarán formularios',
            'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
            'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
            'forms.required' => 'Debe ingresar al menos un formulario',
            'forms.array' => 'Los formularios deben corresponder a una lista válida',
            'forms.min' => 'Tiene que seleccionar formularios si no se asignarán soportes',
            'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
            'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido',
            'observation.string' => 'La observación no es una cadena válida',
            'observation.max' => 'La observación debe tener un máximo de 600 caracteres',
            'active.required' => 'Debe indicar si el grupo de auditoría se encuentra activo o inactivo',
            'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el grupo de auditoría se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
        ];
    }
}
?>