<?php

namespace Router;

use Mgx\Router\Router;
use Middleware\AuthMiddleware;
use Middleware\LogMiddleware;
use Controllers\ProfileController;

class ProfileRoutes
{
    public static function register(Router $router)
    {
        $router->middleware(LogMiddleware::class);
        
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
    }
}
