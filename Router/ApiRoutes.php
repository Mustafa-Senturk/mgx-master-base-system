<?php

namespace Router;

use Mgx\Router\Router;
use Middleware\LogMiddleware;
use Models\User;
use Models\Post;

class ApiRoutes
{
    /**
     * API routes registration
     *
     * @param Router $router
     */
    public function __construct()
    {
        

    }

    public static function register(Router $router)
    {
        $router->middleware(LogMiddleware::class);
        
        $router->group([
            'prefix' => '/api/v1',
            'namespace' => 'App\Controllers\Api'
        ], function($router) {
            // User API endpoints
            $router->get('/users', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $users = User::all();
                    return json_encode([
                        'success' => true,
                        'data' => $users->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Kullanıcılar getirilemedi: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            $router->get('/users/{id}', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $id = $request->getParam('id');
                    $user = User::findOrFail($id);
                    return json_encode([
                        'success' => true,
                        'data' => $user->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(404);
                    return json_encode([
                        'success' => false,
                        'message' => 'Kullanıcı bulunamadı: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            $router->post('/users', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    // Normalde $request->getBody() veya benzer method kullanılır
                    $data = json_decode(file_get_contents('php://input'), true);
                    
                    // Basit validasyon
                    if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
                        http_response_code(400);
                        return json_encode([
                            'success' => false,
                            'message' => 'Name, email ve password alanları gereklidir.'
                        ], JSON_UNESCAPED_UNICODE);
                    }
                    
                    $user = User::create([
                        'name' => $data['name'],
                        'username' => $data['username'] ?? strtolower(str_replace(' ', '', $data['name'])),
                        'email' => $data['email'],
                        'password' => password_hash($data['password'], PASSWORD_DEFAULT)
                    ]);
                    
                    http_response_code(201);
                    return json_encode([
                        'success' => true,
                        'message' => 'Kullanıcı oluşturuldu',
                        'data' => $user->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Kullanıcı oluşturulamadı: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            $router->put('/users/{id}', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $id = $request->getParam('id');
                    $data = json_decode(file_get_contents('php://input'), true);
                    
                    $user = User::findOrFail($id);
                    
                    // Şifre güncellenmişse hash'le
                    if (isset($data['password']) && !empty($data['password'])) {
                        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
                    } else {
                        unset($data['password']); // Boş şifre gönderilirse güncelleme
                    }
                    
                    $user->update($data);
                    
                    return json_encode([
                        'success' => true,
                        'message' => 'Kullanıcı güncellendi',
                        'data' => $user->fresh()->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Kullanıcı güncellenemedi: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            $router->delete('/users/{id}', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $id = $request->getParam('id');
                    $user = User::findOrFail($id);
                    $userName = $user->name;
                    $user->delete();
                    
                    return json_encode([
                        'success' => true,
                        'message' => $userName . ' kullanıcısı silindi'
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Kullanıcı silinemedi: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            // Post API endpoints
            $router->get('/posts', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $posts = Post::with('user')->get();
                    return json_encode([
                        'success' => true,
                        'data' => $posts->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Gönderiler getirilemedi: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            $router->get('/posts/{id}', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $id = $request->getParam('id');
                    $post = Post::with('user')->findOrFail($id);
                    return json_encode([
                        'success' => true,
                        'data' => $post->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(404);
                    return json_encode([
                        'success' => false,
                        'message' => 'Gönderi bulunamadı: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            $router->post('/posts', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $data = json_decode(file_get_contents('php://input'), true);
                    
                    // Basit validasyon
                    if (empty($data['title']) || empty($data['content'])) {
                        http_response_code(400);
                        return json_encode([
                            'success' => false,
                            'message' => 'Title ve content alanları gereklidir.'
                        ], JSON_UNESCAPED_UNICODE);
                    }
                    
                    $post = Post::create([
                        'title' => $data['title'],
                        'content' => $data['content'],
                        'user_id' => $data['user_id'] ?? 1
                    ]);
                    
                    http_response_code(201);
                    return json_encode([
                        'success' => true,
                        'message' => 'Gönderi oluşturuldu',
                        'data' => $post->load('user')->toArray()
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Gönderi oluşturulamadı: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            // Database test endpoint
            $router->get('/test-db', function($request) {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    $userCount = User::count();
                    $postCount = Post::count();
                    
                    return json_encode([
                        'success' => true,
                        'message' => 'Veritabanı bağlantısı başarılı',
                        'data' => [
                            'user_count' => $userCount,
                            'post_count' => $postCount,
                            'timestamp' => date('Y-m-d H:i:s'),
                            'server_time' => date('c'),
                            'php_version' => PHP_VERSION,
                            'environment' => getenv('APP_ENV') ?: 'unknown'
                        ]
                    ], JSON_UNESCAPED_UNICODE);
                } catch (\Exception $e) {
                    http_response_code(500);
                    return json_encode([
                        'success' => false,
                        'message' => 'Veritabanı bağlantı hatası: ' . $e->getMessage()
                    ], JSON_UNESCAPED_UNICODE);
                }
            });
            
            // API Info endpoint - Mgx Router'dan route listesi al
            $router->get('/info', function($request) use ($router) {
                header('Content-Type: application/json; charset=utf-8');
                
                // MainRouter'dan statik route listesini al
                $registeredRoutes = \Router\MainRouter::getRegisteredRoutes();
                
                // Router'dan dinamik route listesini almaya çalış
                $dynamicRoutes = [];
                try {
                    $reflection = new \ReflectionClass($router);
                    
                    if ($reflection->hasProperty('routes')) {
                        $routesProperty = $reflection->getProperty('routes');
                        $routesProperty->setAccessible(true);
                        $routerRoutes = $routesProperty->getValue($router);
                        
                        if (is_array($routerRoutes)) {
                            foreach ($routerRoutes as $method => $methodRoutes) {
                                if (is_array($methodRoutes)) {
                                    foreach ($methodRoutes as $route) {
                                        $dynamicRoutes[] = [
                                            'method' => strtoupper($method),
                                            'path' => $route['pattern'] ?? $route['path'] ?? 'unknown',
                                            'handler' => is_callable($route['handler']) ? 'Closure' : (string)$route['handler']
                                        ];
                                    }
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    $dynamicRoutes = ['error' => 'Router reflection failed: ' . $e->getMessage()];
                }
                
                // Toplam route sayısını hesapla
                $totalRoutes = 0;
                foreach ($registeredRoutes as $group) {
                    $totalRoutes += count($group);
                }
                
                return json_encode([
                    'success' => true,
                    'message' => 'MgxR1 Framework API v1.0 - Route Information',
                    'data' => [
                        'version' => '1.0.0',
                        'framework' => 'MgxR1',
                        'router' => 'Mgx Router',
                        'environment' => getenv('APP_ENV') ?: 'unknown',
                        'total_registered_routes' => $totalRoutes,
                        'dynamic_routes_count' => count($dynamicRoutes),
                        'registered_routes' => $registeredRoutes,
                        'dynamic_routes' => $dynamicRoutes,
                        'route_groups' => [
                            'web' => count($registeredRoutes['web_routes'] ?? []),
                            'admin' => count($registeredRoutes['admin_routes'] ?? []),
                            'api' => count($registeredRoutes['api_routes'] ?? []),
                            'auth' => count($registeredRoutes['auth_routes'] ?? [])
                        ],
                        'timestamp' => date('c'),
                        'server_info' => [
                            'php_version' => PHP_VERSION,
                            'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                            'peak_memory' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
                            'server_time' => date('Y-m-d H:i:s'),
                            'timezone' => date_default_timezone_get()
                        ]
                    ]
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            });
        });
    }
}
