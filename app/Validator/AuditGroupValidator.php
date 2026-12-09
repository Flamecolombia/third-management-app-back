<?php
    namespace App\Validator;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

    class AuditGroupValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'name' => 'required|min:5|max:100|unique:audit_groups,name,'.$this->data['id'],
                'criterion' => 'required|string|in:T,AL',
                'atLeast' => 'required_if:criterion,AL|nullable|integer|min:1',
                'users' => 'required|array|min:1',
                'users.*' => [
                    'integer',
                    Rule::exists('users', 'id')->where(function (Builder $query) {
                        $query->whereNotNull('email')
                            ->where('email', '!=', '');
                    })
                ],
                /* 'supports' => 'required|array|min:1',
                'supports.*' => 'integer|exists:supports,id',
                'forms' => 'required|array|min:1',
                'forms.*' => 'integer|exists:forms,id', */
                'observation' => 'nullable|string|max:600',
                'active' => 'required|boolean',
            ];
        }

        private function messages(){
            return [
                'name.required' => 'El nombre es requerido',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe',               
                'name.min' => 'El nombre debe tener un mínimo de 5 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 100 caracteres',
                'criterion.required' => 'El criterio de aceptación es requerido',
                'criterion.string' => 'El criterio de aceptación debe ser una cadena válida',
                'criterion.in' => 'El criterio de aceptación ingresado no tiene valor válido',
                'atLeast.required_if' => 'El número de aprobaciones mínimas es requerido',
                'atLeast.integer' => 'El número de aprobaciones mínimas ingresado no tiene un valor válido',
                'atLeast.min' => 'El numero de aprobaciones mínimas debe ser mayor o igual a 1',
                'users.required' => 'Debe seleccionar al menos un usuario',
                'users.array' => 'Los usuarios deben corresponder a una lista válida',
                'users.*.integer' => 'Uno o mas de los usuarios ingresados, no es un valor válido',
                'users.*.exists' => 'Uno o mas de los usuarios ingresados, no existe o no tiene un correo electrónico válido',
                /* 'supports.required' => 'Debe ingresar al menos un soporte',
                'supports.array' => 'Los soportes deben corresponder a una lista válida',
                'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
                'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
                'forms.required' => 'Debe ingresar al menos un formulario',
                'forms.array' => 'Los formularios deben corresponder a una lista válida',
                'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
                'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido', */
                'observation.string' => 'La observación no es una cadena válida',
                'observation.max' => 'La observación debe tener un máximo de 600 caracteres',
                'active.required' => 'Debe indicar si el grupo de auditoría se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el grupo de auditoría se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
            ];
        }
    }
?>