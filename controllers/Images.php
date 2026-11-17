<?php namespace PixelVault\Publishing\Controllers;

use Backend\Behaviors\FormController;
use Backend\Behaviors\ListController;
use Backend\Classes\Controller;
use BackendMenu;

class Images extends Controller
{
    public $implement = [ListController::class, FormController::class];
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $requiredPermissions = ['pixelvault.publishing.manage_images'];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('PixelVault.Publishing', 'publishing');
    }
}

