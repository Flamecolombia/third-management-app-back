<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use App\Models\DataLog; // Importamos el modelo Log para registrar los eventos
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class GlobalObserver
{
    private $isConsole;  

    function __construct(){            
        $this->isConsole = app()->runningInConsole();
    } 
    /**
     * Handle the "created" event for any model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function created(Model $model)
    {
        $this->logEvent(
            'creado',
            $model,
            [],
            $model->getAttributes()
        );
    }

    /**
     * Handle the "updated" event for any model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function updated(Model $model)
    {
        $oldValues = $model->getRawOriginal();

        // Obtener únicamente los valores que cambiaron
        $newValues = $model->getChanges();

        $this->logEvent(
            'actualizado',
            $model,
            $oldValues,
            $newValues
        );
    }

    /**
     * Handle the "deleted" event for any model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function deleted(Model $model)
    {
        $this->logEvent('eliminado', $model, $model->getOriginal());
    }

    /**
     * Función para registrar los eventos.
     *
     * @param string $event
     * @param \Illuminate\Database\Eloquent\Model $model
     * @param array $oldValues
     * @param array $newValues
     */
    protected function logEvent(string $event, Model $model, array $oldValues = [], array $newValues = [])
    {
        // Preparamos el mensaje para el log
        $message = '';
        
        if ($event === 'creado') {
            // Si es creado, solo guardamos los valores nuevos
            $message = $this->getColumnValues($newValues);
        } elseif ($event === 'actualizado') {
            // Si es actualizado, guardamos el valor anterior y el nuevo
            $message = 'Valores antiguos: ' . $this->getColumnValues($oldValues) . ' | Valores nuevos: ' . $this->getColumnValues($newValues);
        } elseif ($event === 'eliminado') {
            // Si es eliminado, guardamos los valores antiguos
            $message = 'Valores eliminados: ' . $this->getColumnValues($oldValues);
        }

        $userId = Auth::guard('api')->id();

        if ($this->isConsole || $userId === null) {
            $rootUser = User::select('id')->where('document_number', 'root')->first();
            $userId = $rootUser->id;
        }

        // Guardar en la tabla de logs
        DataLog::create([
            'user_id' => $userId, // ID del usuario autenticado
            'model_name' => get_class($model), // Guardamos el nombre del modelo
            'action' => $event, // Acción realizada (create, update, delete)
            'message' => "Registro {$event} para el modelo {$model->getTable()} con ID: {$model->id}. {$message}",
            'old_data' => $oldValues, // Datos anteriores
            'new_data' => $newValues, // Datos nuevos
        ]);
    }

    /**
     * Obtener los valores de las columnas de un array de datos.
     *
     * @param array $values
     * @return string
     */
    protected function getColumnValues(array $values)
    {
        $columnValues = [];

        foreach ($values as $column => $value) {
            $columnValues[] = "{$column}: {$value}";
        }

        return implode(' | ', $columnValues);
    }
}

