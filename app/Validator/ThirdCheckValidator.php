<?php
    namespace App\Validator;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

    class ThirdCheckValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'name' => [
                    'required',
                    'string',
                    'min:5',
                    'max:150',
                    Rule::unique('third_checks', 'name')
                    ->where(function ($query) {
                        return $query->where('version', $this->data['version']);
                    })
                    ->ignore($this->data['id']),
                ],
                'version' => 'required|string|min:1|max:10',
                'caption' => 'required|min:10|max:200',
                'document' => 'nullable|file|mimes:pdf|max:1024',
                'supports' => 'nullable|array',
                'supports.*' => 'integer|exists:supports,id',
                'forms' => 'nullable|array',
                'forms.*' => 'integer|exists:forms,id',
                'required' => 'required|boolean',
                'active' => 'required|boolean',
            ];
        }

        private function messages(){
            return [
                'name.required' => 'El nombre es requerido',
                'name.string' => 'El nombre no es una cadena válida',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe para la version '.$this->data['version'],
                'name.min' => 'El nombre debe tener un mínimo de 10 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 150 caracteres',
                'version.required' => 'La version nombre es requerida',
                'version.string' => 'La version no es una cadena válida',
                'version.min' => 'La version debe tener un mínimo de un caracter',
                'version.max' => 'La version debe tener un máximo de 10 caracteres',
                'caption.required' => 'La etiqueta es requerida',
                'caption.min' => 'La etiqueta debe tener un mínimo de 10 caracteres',
                'caption.max' => 'La etiqueta debe tener un máximo de 200 caracteres',
                'document.file' => 'El documento debe ser un archivo válido',
                'document.mimes' => 'El documento debe ser un archivo PDF',
                'document.max' => 'El documento debe tener un tamaño maximo de 1 MB',
                'supports.array' => 'Los soportes deben corresponder a una lista válida',
                'supports.*.exists' => 'Uno o mas de los soportes ingresados, no existe',
                'supports.*.integer' => 'Uno o mas de los soportes ingresados, tienen un tipo de dato inválido',
                'forms.array' => 'Los formularios deben corresponder a una lista válida',
                'forms.*.exists' => 'Uno o mas de los formularios ingresados, no existe',
                'forms.*.integer' => 'Uno o mas de los formularios ingresados, tienen un tipo de dato inválido',
                'required.required' => 'Debe indicar si el checkeo es obligatorio',
                'required.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el checkeo es obligatorio u opcional (true, false, 0, 1, "0" o "1")',
                'active.required' => 'Debe indicar si el checkeo se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el checkeo se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
            ];
        }
    }
?>