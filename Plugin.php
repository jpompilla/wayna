<?php namespace Soroche\Wayna;

use System\Classes\PluginBase;
use Backend\Models\User as BackendUserModel;
use Backend\Controllers\Users as BackendUsersController;
use Event;

class Plugin extends PluginBase
{
    public function registerComponents()
    {
    }

    public function registerSettings()
    {
    }
    
    public function registerListColumnTypes()
    {
        return [
            'dolares' => function($value) { 
                return number_format($value, 2);
            }
        ];
    }
    
    public function boot(){
        
        BackendUserModel::extend(function($model) {
            $model->belongsTo['negocio'] = [
                'soroche\Wayna\Models\Negocio'
            ];
            $model->belongsToMany['cursos'] = [
                'soroche\Wayna\Models\Curso',
                'table' => 'soroche_wayna_aulas'
            ];
            $model->hasMany['aulas'] = [
                'soroche\Wayna\Models\Aula'
            ];
            $model->addJsonable('calificacion');
            $model->addJsonable('calculo');

            $model->addDynamicMethod('getProgreso', function () use ($model) {
                $progreso = 0;
                $completados = 0;
                $total = count($model->aulas);
                foreach($model->aulas as $r)
                    if($r->progreso == 100)
                        $completados++;
                
                if ($total)
                    $progreso = round($completados * 100/ $total);

                return $progreso;
            });

            $model->addDynamicMethod('getComisionesMesActual', function () use ($model) {
                $fechaActual = new \DateTimeImmutable('first day of this month');
                $inicioMes   = $fechaActual->format('Y-m-01 00:00:00');
                $finMes      = $fechaActual->format('Y-m-t 23:59:59');

                return (float) \Db::table('soroche_wayna_reservas')
                    ->where('user_id', $model->id)
                    ->whereBetween('fecha_reserva', [$inicioMes, $finMes])
                    ->whereIn('estado', ['Confirmado', 'Abierto', 'Liquidado'])
                    ->whereNull('deleted_at')
                    ->where('user_id', $model->id)
                    ->sum('comision');
            });

            $model->addDynamicMethod('getMesActualCalculo', function () use ($model) {
                $calculo = $model->calculo;

                if (!is_array($calculo) || empty($calculo)) {
                    return null;
                }

                foreach ($calculo as $fila) {
                    if (!empty($fila['activo']) && (int) $fila['activo'] === 1) {
                        return $fila;
                    }
                }

                return null;
            });

            $model->addDynamicMethod('calcularNivel', function () use ($model) {
                $calificacion = $model->calificacion;
                $entrevista = (isset($calificacion['entrevista']) ? $calificacion['entrevista'] : 'Pendiente');
                $progreso = $model->getProgreso();
                $esFundador = (isset($calificacion['fundador']) ? $calificacion['fundador'] : 0);

                //crear matriz calculo                
                $calculo = [];
                $fechaActual = new \DateTimeImmutable('first day of this month');
                $fechaInicio = $fechaActual->modify('-24 months')->format('Y-m-01');
                $fechaFin    = $fechaActual->modify('+5 months')->format('Y-m-t');
                $estaAprobado = ($entrevista === 'Aprobado');
                $mesEntrevista = ($estaAprobado && !empty($model->calificacion['fecha_entrevista']))
                    ? (new \DateTimeImmutable($model->calificacion['fecha_entrevista']))->format('Y-m')
                    : null;

                $comisiones = \Db::table('soroche_wayna_reservas')
                    ->selectRaw("DATE_FORMAT(fecha_reserva, '%Y-%m') as mes, SUM(comision) as total_comision")
                    ->whereBetween('fecha_reserva', [$fechaInicio, $fechaFin])
                    ->whereIn('estado', ['Confirmado', 'Abierto', 'Liquidado'])
                    ->whereNull('deleted_at')
                    ->where('user_id', $model->id)
                    ->groupBy('mes')
                    ->pluck('total_comision', 'mes')
                    ->toArray();
                
                $primerMesConComision = \Db::table('soroche_wayna_reservas')
                    ->where('comision', '>', 0)
                    ->whereIn('estado', ['Confirmado', 'Abierto', 'Liquidado'])
                    ->whereNull('deleted_at')
                    ->selectRaw("MIN(DATE_FORMAT(fecha_reserva, '%Y-%m')) as primer_mes")
                    ->value('primer_mes');

                $sumarMesesAnteriores = function(\DateTimeImmutable $fechaBase, int $cantidadMeses) use ($comisiones): float {
                    $suma = 0.0;
                    for ($m = 1; $m <= $cantidadMeses; $m++) {
                        $mesAnterior = $fechaBase->modify("-$m months")->format('Y-m');
                        $suma += isset($comisiones[$mesAnterior]) ? (float) $comisiones[$mesAnterior] : 0.0;
                    }
                    return $suma;
                };

                // Variables de control para el rango máximo y los valores del mes actual
                $rangoMaximoAlcanzado = 0;
                $rangoMesActual       = 0;
                $porcentajeMesActual  = 2;

                // Recorremos desde -12 (12 meses atrás) hasta +5 (5 meses adelante)
                for ($i = -12; $i <= 5; $i++) {
                    $fecha = $fechaActual->modify("$i months");
                    $mes = $fecha->format('Y-m');
                    $comision = isset($comisiones[$mes]) ? (float) $comisiones[$mes] : 0;
                    $certificado = ($mesEntrevista !== null && $mes >= $mesEntrevista) ? 1 : 0;
                    $rango = 0;
                    $porcentaje = 0;

                    // Calculamos métricas históricas anteriores a este mes
                    $suma3Meses  = $sumarMesesAnteriores($fecha, 3);
                    $suma6Meses  = $sumarMesesAnteriores($fecha, 6);
                    $suma12Meses = $sumarMesesAnteriores($fecha, 12);
                    $tieneComisionAnterior = ($primerMesConComision !== null && $primerMesConComision < $mes);

                    if ($certificado === 0) {
                        $rango = 0;
                        $porcentaje = 2;
                    } else {
                        if ($suma12Meses >= 12000) {
                            $rango = 5;
                            $porcentaje = 13;
                        } elseif ($suma6Meses >= 3000) {
                            $rango = 4;
                            $porcentaje = 12;
                        } elseif ($suma3Meses >= 700) {
                            $rango = 3;
                            $porcentaje = 10;
                        } elseif ($tieneComisionAnterior) {
                            $rango = 2;
                            $porcentaje = 6;
                        } else {
                            // Certificado (1) pero sin comisiones en meses anteriores
                            $rango = 1;
                            $porcentaje = 4;
                        }
                    }

                    $rangoMaximoAlcanzado = max($rangoMaximoAlcanzado, $rango);

                    // Criterio Asesor Fundador: el porcentaje nunca puede ser menor que 10
                    if ($esFundador && $porcentaje < 10) {
                        $porcentaje = 10;
                    }

                    //Recuperarmos rango y porcentaje actual
                    if ($i === 0) {
                        $rangoMesActual      = $rangoMaximoAlcanzado;
                        $porcentajeMesActual = $porcentaje;
                    }

                    $calculo[] = [
                        'activo'    => ($i === 0) ? 1 : 0,
                        'mes'       => $mes,
                        'publicidad'=> 'No definido',
                        'certificado'=> $certificado,
                        'comision'  => $comision,
                        'comision3M'  => $suma3Meses,
                        'comision6M'  => $suma6Meses,
                        'comision12M'  => $suma12Meses,
                        'rango'     => $rangoMaximoAlcanzado,
                        'porcentaje'=> $porcentaje
                    ];
                }

                //trace_log($calculo);
                $model->calculo = $calculo;

                $calificacion['rango'] = $rangoMesActual;
                $calificacion['porcentaje'] = $porcentajeMesActual;
                
                $model->calificacion = $calificacion;
                $model->save();
            });
        });
        
        BackendUsersController::extendFormFields(function($form, $model, $context){

            if (!$model instanceof BackendUserModel)
                return;

            $form->addTabFields([
                'negocio' => [
                    'label'   => 'Negocio',
                    'type' => 'relation',
                    'nameFrom' => 'nombre',
                    'emptyOption' => '-- No asignado --',
                    'tab' => 'Wayna'
                ],
                'telefono' => [
                    'label'   => 'Telefono',
                    'type' => 'text',
                    'tab' => 'Wayna'
                ],
            ]);
        });
        
        Event::listen('backend.form.extendFields', function ($widget) {

            if (
                !$widget->getController() instanceof \RainLab\Pages\Controllers\Index ||
                !$widget->model instanceof \RainLab\Pages\Classes\MenuItem
            ) {
                return;
            }
            
            $widget->addTabFields([
                'viewBag[subtitle]' => [
                    'tab' => 'Details',
                    'type'=> 'text',
                    'label' => 'Subtitle',
                    'comment' => 'Ingresa un subtitulo para el menu',
                    'span' => 'left',
                ],
                'viewBag[thumbnail]' => [
                    'tab' => 'Details',
                    'type'=> 'mediafinder',
                    'label' => 'Thumbnail',
                    'comment' => 'Selecciona una image para el menu',                    
                    'mode' => 'image',
                    'imageWidth' => 100,
                    'imageHeight' => 100,
                    'span' => 'right',
                ],
                'viewBag[stars]' => [
                    'tab' => 'Details',
                    'type'=> 'number',
                    'label' => 'Stars',
                    'comment' => 'Ingresa calificación de este enlace',
                    'step' => 1,
                    'min' => 1,
                    'max' => 5,
                    'span' => 'left',
                ],
                'viewBag[price]' => [
                    'tab' => 'Details',
                    'type'=> 'number',
                    'label' => 'Price from',
                    'comment' => 'Ingresa un monto',
                    'span' => 'left',
                ],
                'viewBag[duration]' => [
                    'tab' => 'Details',
                    'type'=> 'text',
                    'label' => 'Duration',
                    'comment' => 'Ingresa una duracion para el menu',
                    'span' => 'left',
                ],
                'viewBag[description]' => [
                    'tab' => 'Details',
                    'type'=> 'textarea',
                    'label' => 'Description',
                    'comment' => 'Ingresa una descripción para el menu',
                    'size' => 'tiny',
                ],
            ]);
        });
    }
}
