<?php namespace Soroche\Wayna\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use BackendAuth;
use Soroche\Wayna\Models\Aula;
use Backend\Models\User;
use Dompdf\Dompdf;

class Entrenamientos extends Controller
{
    public $implement = [
        'Backend\Behaviors\ListController',
        'Backend\Behaviors\FormController'
    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'attend_entrenamientos' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Soroche.Wayna', 'menu-entrenamiento', 'side-menu-entrenamientos');
    }
    
    public function listExtendQuery($query)
    {
        $user = BackendAuth::getUser();
        $query->where('user_id', $user->id);
        $this->pageTitle = "Campus Virtual";
    }

    public function preview($recordId, $codigo = null)
    {
        $aula = $this->formFindModelObject($recordId);
        $this->pageTitle = $aula->curso->nombre;

        if (empty($aula->contenido)) {
            $aula->contenido = $aula->curso->contenido;
            $aula->save();
        }

        $unidad = 0;
        $actividad = 0;
        if($codigo){
            $unidad = intval(explode('.',$codigo)[0])-1;
            $actividad = intval(explode('.',$codigo)[1])-1;            
        }
        $this->vars['unidad'] = $unidad;
        $this->vars['actividad'] = $actividad;
        $this->vars['formModel'] = $aula;
        $this->vars['codigo'] = $codigo;
    }

    public function onMarcarCompletado()
    {
        $unidad = post('unidad');
        $actividad = post('actividad');
        $aula_id = post('aula_id');
        $aula = Aula::find($aula_id);
        $contenido = $aula->contenido;
        $contenido[$unidad]['actividades'][$actividad]['completado'] = true;
        $aula->contenido = $contenido;
        $aula->save();

        $this->vars['aula'] = $aula;
    }

    public function diploma($userId, $aulaId = null)
    {
        $user = User::find($userId);
        $aula = Aula:: find($aulaId);
        
        $html = $this->makePartial('diploma', ['user' => $user, 'aula' => $aula]);

        $dompdf = new Dompdf(array('enable_remote' => true));
        $dompdf->loadHtml($html);
        
        $customPaper = [0, 0, 1080, 607.5];
        $dompdf->setPaper($customPaper);

        $dompdf->render();

        return $dompdf->stream($user->fullname.' ('.(isset($aula) ? 'Diploma '.$aula->curso->nombre : 'Certificado Embajador').').pdf', array("Attachment" => false));
    }
}
