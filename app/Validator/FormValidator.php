<?php
    namespace App\Validator;

    use Illuminate\Support\Facades\Validator;
    use Illuminate\Validation\Rule;

    class FormValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return [
                'name' => [
                    'required',
                    'string',
                    'min:5',
                    'max:150',
                    Rule::unique('forms', 'name')
                    ->where(function ($query) {
                        return $query->where('version', $this->data['version']);
                    })
                    ->ignore($this->data['id']),
                ],
                'version' => [
                    'required',
                    'string',
                    'min:1',
                    'max:10',
                ],
                'structure' => [
                    'required',
                    'json'
                ],
                'order' => [
                    'required',
                    'integer'
                ],
                'active' => [
                    'required',
                    'boolean'
                ],
            ];
        }

        private function messages(){
            return [
                'name.required' => 'El nombre es requerido',
                'name.string' => 'El nombre debe ser una cadena de texto válida',
                'name.min' => 'El nombre debe tener al menos 5 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 150 caracteres',
                'name.unique' => 'Ya existe un formulario con este nombre para esta versión',
                'version.required' => 'La version del formulario es requerida',
                'version.string' => 'La versión debe ser una cadena de texto válida',
                'version.min' => 'La version debe tener al menos 1 caracter',
                'version.max' => 'La versión debe tener un máximo de 10 caracteres',
                'structure.required' => 'La estructura es requerida',
                'structure.json' => 'La estructura debe ser un JSON válido',
                'order.required' => 'Debe indicar el orden de presentación',
                'order.integer' => 'El orden de presentación debe ser un numero entero',
                'active.required' => 'Debe indicar si el formulario se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el formulario se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
            ];
        }
    }
?>