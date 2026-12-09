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

    public function index()
    {
        $this->requireViewEmbajadores();

        return $this->asExtension('ListController')->index();
    }

    public function update($recordId = null, $context = null)
    {
        $this->requireViewEmbajadores();

        return $this->asExtension('FormController')->update($recordId, $context);
    }

    public function listExtendQuery($query)
    {
        $query
            ->where('role_id',3);
    }

    public function listExtendColumns($host)
    {
        if (!$this->canManageEmbajadores()) {
            $host->showCheckboxes = false;
        }
    }

    public function formExtendFields($host, $fields)
    {
        if ($this->canManageEmbajadores()) {
            return;
        }

        foreach ($fields as $field) {
            $fieldName = $field->fieldName;
            $editableField = $host->isNested
                ? in_array($fieldName, ['entrevista', 'fecha_entrevista'], true)
                : $fieldName === 'calificacion';

            if ($editableField) {
                continue;
            }

            if ($fieldName == 'calculo')
                $field->hidden = true;    

            $field->readOnly = true;
            $field->disabled = true;
            if ($field->type === 'widget') {
                $field->config['disabled'] = true;
            }
        }
    }

    public function create($context = null)
    {
        $this->requireManageEmbajadores();

        return $this->asExtension('FormController')->create($context);
    }

    public function create_onSave($context = null)
    {
        $this->requireManageEmbajadores();

        return $this->asExtension('FormController')->create_onSave($context);
    }

    public function update_onSave($recordId = null, $context = null)
    {
        $this->requireViewEmbajadores();

        return $this->asExtension('FormController')->update_onSave($recordId, $context);
    }

    public function index_onDelete()
    {
        $this->requireManageEmbajadores();

        return $this->asExtension('ListController')->index_onDelete();
    }

    public function update_onDelete($recordId = null)
    {
        $this->requireManageEmbajadores();

        return $this->asExtension('FormController')->update_onDelete($recordId);
    }

    public function formBeforeSave($model)
    {
        if ($this->canManageEmbajadores() || !$model->exists) {
            return;
        }

        $originalCalificacion = $model->calificacion ?: [];
        $model->bindEventOnce('model.beforeSave', function () use ($model, $originalCalificacion) {
            // Preserve the rest of the JSON field when the read-only inputs are omitted from the form.
            $submittedCalificacion = is_array($model->calificacion) ? $model->calificacion : [];
            $calificacion = $originalCalificacion;

            foreach (['entrevista', 'fecha_entrevista'] as $field) {
                if (array_key_exists($field, $submittedCalificacion)) {
                    $calificacion[$field] = $submittedCalificacion[$field];
                }
            }

            $model->calificacion = $calificacion;
        });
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
        $this->requireManageEmbajadores();

        //trace_log(post('checked'));
        $users_ids = post('checked');
        $users = User::whereIn('id', $users_ids)->get();
        //trace_log($users);        
        foreach($users as $user){
            $user->calcularNivel();
        }
        
        return \Flash::success('Niveles calculados correctamente');
    }

    private function canManageEmbajadores()
    {
        return BackendAuth::getUser()->hasAccess('manage_embajadores');
    }

    private function requireViewEmbajadores()
    {
        if (!$this->canManageEmbajadores() && !BackendAuth::getUser()->hasAccess('view_embajadores')) {
            abort(403);
        }
    }

    private function requireManageEmbajadores()
    {
        if (!$this->canManageEmbajadores()) {
            abort(403);
        }
    }
}
