<?php

namespace Router;

use Mgx\Router\Router;
use Middleware\LogMiddleware;
use Controllers\WebController;

class WebRoutes
{
    public static function register(Router $router)
    {
        $router->middleware(LogMiddleware::class);

        $router->get('/', [WebController::class, 'home']);
        $router->get('/about', [WebController::class, 'about']);
        $router->get('/contact', [WebController::class, 'contact']);
        $router->get('/users', [WebController::class, 'users']);
        $router->get('/users/{id}', [WebController::class, 'userProfile']);
    }
}
