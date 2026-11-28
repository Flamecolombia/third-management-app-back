<?php
    namespace App\Validator;
    use Illuminate\Support\Facades\Validator;

    class DynamicListValidator{

        private $data;

        public function validate($data, $id){
            $this->data = $data;
            $this->data['id'] = $id;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[
                'name' => 'required|string|min:5|max:100|unique:dynamic_lists,name,'.$this->data['id'],
                'databaseTable' => 'required|integer|exists:database_tables,id',
                'filters' => 'nullable|array',
                'filters.*' => 'required|array',
                'filters.*.table' => 'required|integer|exists:database_tables,id',
                'filters.*.column' => 'required|string|min:1|max:20',
                'active' => 'required|boolean',
            ];
        }

        private function messages(){
            return [
                'name.required' => 'El nombre es requerido',
                'name.string' => 'El nombre debe ser una cadena válida',
                'name.min' => 'El nombre debe tener un mínimo de 5 caracteres',
                'name.max' => 'El nombre debe tener un máximo de 100 caracteres',
                'name.unique' => 'El nombre "'.$this->data['name'].'", ya existe',
                'table.required' => 'La tabla es requerida',
                'table.integer' => 'La tabla ingresada debe ser un entero válido',
                'table.exists' => 'La tabla ingresada no existe',
                'filters.array' => 'Los filtros deben corresponder a una lista válida',
                'filters.*' => 'Los filtros deben corresponder a una lista válida',
                'filters.*.table.required' => 'Debe selecionar todas las tablas del filtro',
                'filters.*.table.integer' => 'Uno o mas de las tablas de filtro ingresadas, tienen un tipo de dato inválido',
                'filters.*.table.exists' => 'Uno o mas de los filtros ingresados, tienen un tipo de dato inválido',
                'filters.*.column.required' => 'Debe ingresar todas las columnas de filtro',
                'filters.*.column.string' => 'Una o varias columnas de filtro no son una cadena válida',
                'filters.*.column.min' => 'Las columnas deben tener al menos un caracter',
                'filters.*.column.max' => 'Las columnas deben tener un máximo de 20 caracteres',
                'active.required' => 'Debe indicar si el listado dinámico se encuentra activo o inactivo',
                'active.boolean' => 'Debe usar alguno de los siguientes valores para indicar si el listado dinámicose encuentra activo o inactivo (true, false, 0, 1, "0" o "1")',
            ];
        }
    }
?>