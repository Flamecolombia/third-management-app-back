<?php
    namespace App\Validator;

    use Illuminate\Support\Facades\Validator;

    class AuthValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'nit' => 'required',
                'email' => 'required|email',
            ];
        }

        private function messages(){
            return [
                'nit.required' => 'Debe ingresar un número de identificación',
                'email.required' => 'Debe ingresar un correo electrónico',
                'email.email' => 'El correo electrónico debe tener un formato válido',
            ];
        }
    }
?>