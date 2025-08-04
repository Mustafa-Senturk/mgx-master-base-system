<?php

namespace Router;

use Mgx\Router\Router;
use Middleware\LogMiddleware;
use Controllers\AuthController;

class AuthRoutes
{
    public static function register(Router $router)
    {
        $router->middleware(LogMiddleware::class);

        // Giriş routes
        $router->get('/login', [AuthController::class, 'showLoginForm']);
        $router->post('/login', [AuthController::class, 'login']);
        
        // Çıkış route
        $router->get('/logout', [AuthController::class, 'logout']);
        $router->post('/logout', [AuthController::class, 'logout']);
        
        // Kayıt routes (opsiyonel)
        $router->get('/register', [AuthController::class, 'showRegisterForm']);
        $router->post('/register', [AuthController::class, 'register']);
    }
}
