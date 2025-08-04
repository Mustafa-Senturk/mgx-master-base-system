<?php

namespace Router;

use Mgx\Router\Router;
use Middleware\AuthMiddleware;
use Middleware\LogMiddleware;
use Controllers\AdminController;
use Controllers\ProfileController;
use Controllers\ModuleController;
use Controllers\UserController;
use Controllers\LogController;
use Core\Helpers\RouteHelper;

class AdminRoutes
{
    public static function register(Router $router)
    {
        $router->middleware(LogMiddleware::class);
        
        // ENV'den admin prefix'i al
        $adminPrefix = RouteHelper::getAdminPrefix();
        
        $router->group([
            'prefix' => $adminPrefix,
            'middleware' => [AuthMiddleware::class],
            'namespace' => 'App\Controllers'
        ], function($router) {
            $router->get('/', [AdminController::class, 'dashboard']);
            $router->get('/dashboard', [AdminController::class, 'dashboard']);
            
            // Kullanıcı yönetimi
            $router->get('/users', [UserController::class, 'index']);
            $router->get('/users/create', [UserController::class, 'create']);
            $router->post('/users', [UserController::class, 'store']);
            $router->get('/users/{id}', [UserController::class, 'show']);
            $router->get('/users/{id}/edit', [UserController::class, 'edit']);
            $router->post('/users/{id}', [UserController::class, 'update']);
            $router->delete('/users/{id}', [UserController::class, 'destroy']);
            $router->get('/users/{id}/permissions', [UserController::class, 'permissions']);
            $router->post('/users/{id}/permissions', [UserController::class, 'updatePermissions']);
            $router->post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus']);
            
            
            
            // Modül yönetimi
            $router->get('/modules', [ModuleController::class, 'modules']);
            $router->get('/modules/categories', [ModuleController::class, 'categories']);
            $router->get('/modules/create', [ModuleController::class, 'create']);
            $router->post('/modules/create', [ModuleController::class, 'store']);
            $router->get('/modules/{name}', [ModuleController::class, 'moduleShow']);
            $router->post('/modules/{name}/toggle', [ModuleController::class, 'moduleToggle']);
            $router->post('/modules/{name}/install', [ModuleController::class, 'moduleInstall']);
            $router->get('/modules/{name}/settings', [ModuleController::class, 'moduleSettings']);
            $router->post('/modules/{name}/settings', [ModuleController::class, 'moduleSettings']);
            $router->get('/modules/{name}/config', [ModuleController::class, 'moduleConfig']);
            $router->post('/modules/{name}/config', [ModuleController::class, 'moduleConfig']);
            $router->post('/modules/{name}/config/migration', [ModuleController::class, 'moduleMigration']);
            $router->post('/modules/discover', [ModuleController::class, 'moduleDiscover']);
            
            // Ayarlar
            $router->get('/settings', [AdminController::class, 'settings']);
            
            // Log yönetimi
            $router->get('/logs', [LogController::class, 'index']);
            $router->get('/logs/user/{id}', [LogController::class, 'userLogs']);
            $router->get('/logs/security', [LogController::class, 'security']);
            $router->get('/logs/{id}', [LogController::class, 'show']);
            $router->post('/logs/cleanup', [LogController::class, 'cleanup']);
            $router->post('/logs/resolve-incident', [LogController::class, 'resolveIncident']);
            $router->post('/logs/block-ip', [LogController::class, 'blockIP']);
            $router->get('/logs/export-threat-report', [LogController::class, 'exportThreatReport']);
            
            $router->group([
                    'prefix' => '/profile',
                    'middleware' => [AuthMiddleware::class],
                    'namespace' => 'App\Controllers'
                ], function($router) {
                    $router->get('/', [ProfileController::class, 'index']);
                    $router->get('/edit', [ProfileController::class, 'edit']);
                    $router->post('/update', [ProfileController::class, 'update']);
                    $router->post('/upload-photo', [ProfileController::class, 'uploadPhoto']);
                    $router->post('/delete-photo', [ProfileController::class, 'deletePhoto']);
                    $router->get('/logs', [ProfileController::class, 'logs']);
                });



        });
    }
}
