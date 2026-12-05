<?php namespace Soroche\Wayna\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use BackendAuth;
use Backend\Models\User;

class Embajadores extends Controller
{
    public $implement = [
        'Backend\Behaviors\ListController',
        'Backend\Behaviors\FormController'
    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Soroche.Wayna', 'menu-embajadores');
    }

    public function listExtendQuery($query)
    {
        $query
            ->where('role_id',3);
    }

    public function formBeforeCreate($model)
    {
        $model->role_id = 3; // Rol Embajador+
        $model->negocio_id = 1; // Negocio Machupicchu+
    }

    public function dashboard(){
        $user = BackendAuth::getUser();
        return \Backend::redirect('soroche/wayna/embajadores/preview/'.$user->id);
    }

    public function preview($recordId){
        $this->pageTitle = "Dashboard de Embajador";
        BackendMenu::setContext('Soroche.Wayna', 'menu-mi-dashboard');
        return $this->asExtension('FormController')->preview($recordId);
    }

    public function onCalcularNivel(){
        //trace_log(post('checked'));
        $users_ids = post('checked');
        $users = User::whereIn('id', $users_ids)->get();
        //trace_log($users);        
        foreach($users as $user){
            $user->calcularNivel();
        }
        
        return \Flash::success('Niveles calculados correctamente');
    }
}
