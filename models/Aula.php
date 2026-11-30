<?php namespace Soroche\Wayna\Models;

use Model;

/**
 * Model
 */
class Aula extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
    use \Winter\Storm\Database\Traits\SoftDelete;

    protected $dates = ['deleted_at'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'soroche_wayna_aulas';

    /**
     * @var array Validation rules
     */
    public $rules = [
    ];
    
    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = ['contenido'];
    
    public $belongsTo = [        
        'curso' => [
            'soroche\Wayna\Models\Curso'
        ],
        'user' => [
            'Backend\Models\User'
        ],
    ];

    public function getContenidoCreadoAttribute(){
        if (empty($this->contenido)) {
            $this->contenido = $this->curso->contenido;
            $this->save();
        }
        return $this->contenido;
    }

    public function getProgresoAttribute()
    {
        $totalActividades = 0;
        $actividadesCompletadas = 0;
        
        if (isset($this->contenido))
        foreach ($this->contenido as $unidad) {
            foreach ($unidad['actividades'] as $actividad) {
                $totalActividades++;
                if (isset($actividad['completado']) && $actividad['completado']) {
                    $actividadesCompletadas++;
                }
            }
        }

        if ($totalActividades === 0) {
            return 0;
        }

        return ($actividadesCompletadas / $totalActividades) * 100;
    }

    public function getNroUnidadesAttribute(){
        $rpta = 0;
        if (isset($this->contenido))
        foreach($this->contenido as $unidad)
            $rpta++;
        return $rpta;
    }

    public function getDuracionAttribute(){
        $rpta = '00:00';
        $totalSegundos = 0;
        if (isset($this->contenido)){
            foreach($this->contenido as $unidad)
                foreach ($unidad['actividades'] as $actividad){
                    list($minutos, $segundos) = explode(':', $actividad['duracion']);
                    $totalSegundos += ($minutos * 60) + $segundos;
                }
            $horas = floor($totalSegundos / 3600);
            $minutosRestantes = floor(($totalSegundos % 3600) / 60);
            $rpta = sprintf('%02d:%02d', $horas, $minutosRestantes);
        }
        return $rpta;
    }

    public function progreso($unidad_index)
    {
        $totalActividades = 0;
        $actividadesCompletadas = 0;
        
        if (isset($this->contenido))
        foreach ($this->contenido[$unidad_index]['actividades'] as $actividad) {
            $totalActividades++;
            if (isset($actividad['completado']) && $actividad['completado']) {
                $actividadesCompletadas++;
            }
        }

        if ($totalActividades === 0) {
            return 0;
        }

        return ($actividadesCompletadas / $totalActividades) * 100;
    }
}
