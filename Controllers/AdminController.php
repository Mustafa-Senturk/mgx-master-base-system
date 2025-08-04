<?php

namespace Controllers;

use Models\User;

class AdminController extends BaseController
{
    public $admin_prefix = '/admin';

    public function __construct(){
        parent::__construct();
        
        // Admin alanında sidebar menü verilerini ekle
        $this->twig->addGlobal('admin_prefix', $this->admin_prefix);

    }

    public function dashboard($request)
    {
      

        return $this->render('admin/dashboard.twig', [
            'title' => 'Admin Dashboard',
            'stats' => null
        ]);
    }


   

    public function settings($request)
    {
        return $this->render('admin/settings.twig', [
            'title' => 'Sistem Ayarları',
            'settings' => [
                'app_name' => getenv('APP_NAME'),
                'app_env' => getenv('APP_ENV'),
                'app_debug' => getenv('APP_DEBUG'),
                'db_connection' => getenv('DB_CONNECTION'),
                'cache_enabled' => true
            ]
        ]);
    }



    
}
