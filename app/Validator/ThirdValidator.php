<?php
    namespace App\Validator;

    use Illuminate\Support\Facades\Validator;

    class ThirdValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'nit' => 'required|min:2|max:50|unique:thirds,nit,'.$this->data['id'],
                'name' => 'required|min:4|max:200|unique:thirds,name,'.$this->data['id'],
                'tnsThird' => 'nullable|integer|unique:thirds,tns_id,'.$this->data['id'].'|exists:'.config('envvars.tns_connection').'.TERCEROS,TERID',
                'user' => 'nullable|integer|exists:users,id|unique:thirds,user,'.$this->data['id'],
            ];
        }

        private function messages(){
            return [
                'nit.required' => 'El NIT es requerido',
                'nit.unique' => 'El NIT "'.$this->data['nit'].'", ya existe',               
                'nit.min' => 'El NIT debe tener un mínimo de 2 caracteres',
                'nit.max' => 'El NIT debe tener un máximo de 50 caracteres',
                'name.required' => 'El nombre es requerido',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe',               
                'name.min' => 'El nombre debe tener un mínimo de 4 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 200 caracteres',
                'tnsThird.integer' => 'El tercero TNS ingresado tiene un tipo de dato inválido',
                'tnsThird.unique' => 'El tercero TNS ingresado ya esta relacionado a otro tercero',
                'tnsThird.exists' => 'El tercero TNS ingresado no existe en TNS',
                'user.integer' => 'El usuario ingresado tiene un tipo de dato inválido',
                'user.unique' => 'El usuario ingresado ya esta relacionadoa otro tercero',
                'user.exists' => 'El usuario ingresado no existe',
            ];
        }
    }
?>