<?php
    namespace App\Validator;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

    class SupportValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'code' => 'required|min:2|max:20|unique:supports,code,'.$this->data['id'],
                'name' => 'required|min:3|max:200|unique:supports,name,'.$this->data['id'],
                'allowedExtensions' => 'required|array|min:1',
                'maxSize' => 'required|integer|min:10|max:10240',
                'template' => 'nullable|file|max:1024',
                'observation' => 'nullable|max:600',
                'hasIssueDate' => 'required|boolean',
                'hasExpirationDate' => 'required|boolean',
                'active' => 'required|boolean',
            ];
        }

        private function messages(){
            return [
                'code.required' => 'El código es requerido',
                'code.unique' => 'El código "'.$this->data['code'].'", ya existe',
                'code.min' => 'El código debe tener un mínimo de 2 caracteres',
                'code.max' => 'El código debe tener un máximo de 20 caracteres',
                'name.required' => 'El nombre es requerido',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe',
                'name.min' => 'El nombre debe tener un mínimo de 3 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 200 caracteres',
                'allowedExtensions.required' => 'Debe seleccionar las extensiónes válidas',
                'allowedExtensions.array' => 'Las extensiones válidas debe, ser un arreglo válido',
                'allowedExtensions.min' => 'Debe proporsionar al menos una extensión válida',
                'maxSize.required' => 'El tamaño máximo es requerido',
                'maxSize.integer' => 'El tamaño máximo debe ser un numero entero válido',
                'maxSize.min' => 'El tamaño máximo debe ser de al menos 10 KB',
                'maxSize.max' => 'El tamaño máximo debe ser de máximo 10240 KB',
                'template.file' => 'La plantilla del soporte debe ser un archivo válido',
                'template.max' => 'La plantilla del soporte debe tener un tamaño maximo de 1 MB',
                'observation.max' => 'La observacion debe tener un máximo de 600 caracteres',
                'hasExpirationDate.required' => 'Debe indicar si el soporte maneja fecha de expiración',
                'hasExpirationDate.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el soporte maneja fecha de expiración (true, false, 0, 1, "0" o "1")',
                'hasIssueDate.required' => 'Debe indicar si el soporte maneja fecha de expedición',
                'hasIssueDate.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el soporte maneja fecha de expedición (true, false, 0, 1, "0" o "1")',
                'active.required' => 'Debe indicar si el soporte se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el soporte se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
            ];
        }
    }
?>