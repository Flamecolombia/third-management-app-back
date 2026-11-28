<?php
    namespace App\Validator;
    use Illuminate\Support\Facades\Validator;

    class UserValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[                             
                'documentNumber' => 'required|min:5|max:15|unique:users,document_number,'.$this->data['id'],
                'name' => 'required|min:5|max:50',
                'phone' => 'required|min:5|max:15',
                'email' => 'required|email|min:3|max:200',
                'roles' => 'nullable|array',
                'roles.*' => 'integer|exists:roles,id',
                'active' => 'required|boolean',
                'password' => 'nullable|min:5|max:20|required_with:confirmPassword',
                'confirmPassword' => 'nullable|same:password|required_with:password'
            ];
        }

        private function messages(){
            return [
                'documentNumber.required' => 'El número de documento es requerido',
                'documentNumber.unique' => 'El número de documento "'.$this->data['documentNumber'].'" ya se encuentra registrado',
                'documentNumber.min' => 'El número de documento debe tener un mínimo de 5 caracteres',
                'documentNumber.max' => 'El número de documento debe tener un máximo de 15 caracteres',
                'name.required' => 'El nombre es requerido',
                'name.min' => 'El nombre debe tener un mínimo de 5 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 50 caracteres',
                'phone.required' => 'El número de teléfono es requerido',
                'phone.min' => 'El número de teléfono debe tener un mínimo de 5 caracteres',
                'phone.max' => 'El número de teléfono debe tener un máximo de 15 caracteres',
                'email.required' => 'El correo electrónico es requerido',
                'email.email' => 'El correo electrónico debe tener un formato válido',
                'email.min' => 'El correo electrónico debe tener un mínimo de 3 caracteres',
                'email.max' => 'El correo electrónico debe tener un máximo de 200 caracteres',
                'active.required' => 'Debe indicar si el usuario se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el usuario se encuentra activo o no (true, false, 0, 1, "0" o "1")',
                'password.min' => 'La contraseña debe tener un mínimo de 5 caracteres',
                'password.max' => 'La contraseña debe tener un máximo de 20 caracteres',
                'password.required_with' => 'Debe ingresar la contraseña',
                'confirmPassword.same' => 'La contraseña y su confirmación no coinciden',
                'confirmPassword.required_with' => 'Debe ingresar la confirmación de contraseña',
                'roles.array' => 'Los roles deben corresponder a una lista válida o un valor nulo',
                'roles.*.exists' => 'Uno o mas de los roles ingresados, no existe',
                'roles.*.integer' => 'Uno o mas de los roles ingresados, tienen un tipo de dato inválido',
            ];
        }
    }
?>