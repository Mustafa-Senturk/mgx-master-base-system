<?php

namespace Router;

use Mgx\Router\Router;
use Router\WebRoutes;
use Router\AdminRoutes;
use Router\ApiRoutes;
use Router\AuthRoutes;
use Router\ProfileRoutes;
use Core\Modules\ModuleManager;

class MainRouter
{
    private $router;
    private $moduleManager;

    public function __construct()
    {
        $this->router = new Router();
        $this->moduleManager = ModuleManager::getInstance();
        $this->registerRoutes();
        $this->loadModules();
    }

    private function registerRoutes()
    {
        // Auth routes kaydı (middleware'siz)
        AuthRoutes::register($this->router);
        
        // Profile routes kaydı (AuthMiddleware ile korunuyor)
        ProfileRoutes::register($this->router);
        
        // Web routes kaydı
        WebRoutes::register($this->router);
        
        // Admin routes kaydı (AuthMiddleware ile korunuyor)
        AdminRoutes::register($this->router);
        
        // API routes kaydı
    /** GEÇİÇİ OLARAK KALDIRILDI */
       // ApiRoutes::register($this->router);
        
        // Fallback route
        $this->router->fallback(function() {
            return 'Sayfa bulunamadı!';
        });
    }

    /**
     * Modülleri lazy loading ile yükle
     */
    private function loadModules()
    {
        // Tüm aktif modülleri yükle
        $loadedModules = $this->moduleManager->loadAllModules($this->router);
        

    }

    /**
     * Belirli bir modülü yükle
     */
    public function loadModule($moduleName)
    {
        return $this->moduleManager->loadModule($moduleName, $this->router);
    }

    /**
     * Yüklenen modülleri getir
     */
    public function getLoadedModules()
    {
        return $this->moduleManager->getLoadedModules();
    }

    /**
     * Tüm modülleri getir
     */
    public function getAllModules()
    {
        return $this->moduleManager->getAllModules();
    }

    /**
     * Modül durumunu değiştir
     */
    public function toggleModule($moduleName, $enabled = null)
    {
        return $this->moduleManager->toggleModule($moduleName, $enabled);
    }

    /**
     * Yeni modül oluştur
     */
    public function createModule($moduleName, $moduleInfo = [])
    {
        return $this->moduleManager->createModule($moduleName, $moduleInfo);
    }

    public function dispatch()
    {
        return $this->router->dispatch();
    }

    public function getRouter()
    {
        return $this->router;
    }

    public function getAllRoutes()
    {
        $routes = [];
        
        try {
            $reflection = new \ReflectionClass($this->router);
            
            // Router'ın internal yapısını incele
            $properties = $reflection->getProperties(\ReflectionProperty::IS_PROTECTED | \ReflectionProperty::IS_PRIVATE);
            
            foreach ($properties as $property) {
                $property->setAccessible(true);
                $value = $property->getValue($this->router);
                
                // Routes benzeri bir array arıyoruz
                if (is_array($value) && !empty($value)) {
                    foreach ($value as $key => $item) {
                        if (is_array($item)) {
                            $routes[$property->getName()][$key] = $item;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Reflection başarısız olursa boş array döndür
            $routes = [];
        }
        
        return $routes;
    }

    public static function getRegisteredRoutes()
    {
        // Static method ile tüm kayıtlı route'ları döndür
      return [
            'web_routes' => [
                'GET /' => 'Ana sayfa',
                'GET /about' => 'Hakkımızda',
                'GET /contact' => 'İletişim',
                'GET /blog' => 'Blog listesi',
                'GET /blog/{id}' => 'Blog detayı',
                'GET /users' => 'Kullanıcı listesi',
                'GET /users/{id}' => 'Kullanıcı profili'
            ],
            'admin_routes' => [
                'GET /admin' => 'Admin dashboard',
                'GET /admin/users' => 'Kullanıcı yönetimi',
                'POST /admin/users' => 'Kullanıcı oluştur',
                'GET /admin/users/{id}/edit' => 'Kullanıcı düzenle',
                'POST /admin/users/{id}' => 'Kullanıcı güncelle',
                'DELETE /admin/users/{id}' => 'Kullanıcı sil',
                'GET /admin/posts' => 'Gönderi yönetimi',
                'GET /admin/settings' => 'Sistem ayarları'
            ],
            'api_routes' => [
                'GET /api/v1/users' => 'API: Kullanıcı listesi',
                'GET /api/v1/users/{id}' => 'API: Kullanıcı detayı',
                'POST /api/v1/users' => 'API: Kullanıcı oluştur',
                'PUT /api/v1/users/{id}' => 'API: Kullanıcı güncelle',
                'DELETE /api/v1/users/{id}' => 'API: Kullanıcı sil',
                'GET /api/v1/posts' => 'API: Gönderi listesi',
                'GET /api/v1/posts/{id}' => 'API: Gönderi detayı',
                'POST /api/v1/posts' => 'API: Gönderi oluştur',
                'GET /api/v1/test-db' => 'API: Veritabanı testi',
                'GET /api/v1/info' => 'API: Bilgi ve route listesi'
            ],
            'auth_routes' => [
                'GET /login' => 'Giriş formu',
                'POST /login' => 'Giriş işlemi',
                'GET /logout' => 'Çıkış işlemi',
                'POST /logout' => 'Çıkış işlemi',
                'GET /register' => 'Kayıt formu',
                'POST /register' => 'Kayıt işlemi'
            ]
        ];
    }
}
