<?php
    namespace App\Validator;
    use Illuminate\Support\Facades\Validator;

    class RoleValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                "name" => "required|min:5|max:30|unique:roles,name,".$this->data['id'],
                'active' => 'required|boolean',
                'homeUrl' => 'nullable|string|max:150',
                'permissions.*' => 'nullable|exists:permissions,id',
            ];
        }

        private function messages(){
            return [
                'name.required' => 'El nombre es requerido',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe',
                'name.min' => 'El nombre debe tener un mínimo de 5 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 30 caracteres',
                'active.required' => 'Debe indicar si el rol se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el rol se encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
                'permissions.*' => 'Uno o varios de los permisos seleccionados no existen'
            ];
        }
    }
?>