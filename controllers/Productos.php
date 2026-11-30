<?php namespace Soroche\Wayna\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use BackendAuth;
use Soroche\Wayna\Models\Servicio;

class Productos extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'view_productos' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Soroche.Wayna', 'menu-productos');
    }
    
    public function listExtendQuery($query)
    {
        $user = BackendAuth::getUser();
        //$rpta = 
            $query
                ->where('negocio_id', $user->negocio_id)
                ->whereIn('tipo', ['Paquete'])
                //->whereIn('tipo', ['Paquete','Tour'])
                ->whereIn('estado', ['Interno'])
                ;
                //->get();
        //dd($rpta);
    }

    public function index()
    {
        $user = BackendAuth::getUser();        
        $this->vars['formModel'] = $user;
        
        $this->asExtension('ListController')->index();

        $listWidget = $this->listGetWidget();
        $listWidget->recordsPerPage = 100;
    }

    public function onFiltro(){
        $estrellas = post('estrellas');
        $duracion = post('duracion');
        $user = BackendAuth::getUser();

        $paquetes = Servicio::where('negocio_id', $user->negocio_id)
                ->whereIn('tipo', ['Paquete'])
                ->whereIn('estado', ['Interno'])
                ->where('nombre', 'like', '%('.(in_array($estrellas,[3,4]) ? $estrellas : '%').' Estrellas)%')
                ->where('nombre', 'REGEXP', $duracion)
                ->orderBy('nombre')
                ->get();
        
        $this->vars['estrellas'] = $estrellas;
        $this->vars['duracion'] = $duracion;
        $this->vars['records'] = $paquetes;
        $this->vars['porcentaje'] = $user->calificacion['porcentaje'];

        trace_log('onFiltro'.post('estrellas').'-'.post('duracion'));
    }
}
