<?php

namespace Controllers;

use Twig\Template;




use Core\Template\TwigManager;
use Controllers\AuthController;
use Core\Helpers\RouteHelper;
use Core\Locale\LocaleManager;
use Core\Database\DatabaseManager;
use Core\Logger\Logger;

abstract class BaseController
{
    protected $twig;
    protected $localeManager;
    protected $base_url = '';
    protected $db;
    protected $qb;
    public $admin_prefix;
    protected $logger;


    public function __construct()
    {
        $this->twig = TwigManager::getTwig();
        $this->localeManager = LocaleManager::getInstance();
        $this->admin_prefix = RouteHelper::getAdminPrefix();
        $this->db = DatabaseManager::getConnection();
        $this->qb = DatabaseManager::getQueryBuilder();
        $this->logger = Logger::getInstance();
    }

    protected function render($template, $variables = [])
    {
        // Tüm şablonlara auth bilgilerini ekle
        $variables['auth'] = [
            'user' => AuthController::getUser(),
            'logged_in' => AuthController::checkIsLoggedIn()
        ];
        
        // Tüm şablonlara dil bilgilerini ekle (düzleştirilmiş yapı)
        $variables['current_locale'] = $this->localeManager->getCurrentLocale();
        $variables['default_locale'] = $this->localeManager->getDefaultLocale();
        $variables['supported_locales'] = $this->localeManager->getSupportedLocales();
        $variables['language_switch_urls'] = $this->localeManager->getLanguageSwitchUrls();
        $variables['admin_prefix'] = $this->admin_prefix;
        // Locale object da ekle (geriye uyumluluk için)
        $variables['locale'] = [
            'current' => $this->localeManager->getCurrentLocale(),
            'default' => $this->localeManager->getDefaultLocale(),
            'supported' => $this->localeManager->getSupportedLocales(),
            'switch_urls' => $this->localeManager->getLanguageSwitchUrls()
        ];
        
        // Admin alanında sidebar menü verilerini ekle
        //if (strpos($template, 'admin/') === 0) {
            $variables['sidebar_modules'] = $this->getSidebarModules();
            $variables['sidebar_menu'] = $this->getSidebarMenu();
            $variables['current_url'] = $_SERVER['REQUEST_URI'] ?? '';
            $variables['flash_messages'] = $this->getFlashMessages();
       // }
        echo TwigManager::render($template, $variables);
    }

    protected function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        return json_encode($data);
    }

    protected function redirect($url, $statusCode = 302)
    {
        http_response_code($statusCode);
        header("Location: $url");
        exit;
    }

    protected function addFlashMessage($type, $message)
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        if (!isset($_SESSION['flash_messages'])) {
            $_SESSION['flash_messages'] = [];
        }
        
        $_SESSION['flash_messages'][] = [
            'type' => $type,
            'message' => $message
        ];
    }

    protected function getFlashMessages()
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $messages = $_SESSION['flash_messages'] ?? [];
        unset($_SESSION['flash_messages']);
        
        return $messages;
    }

    // Auth helper methods
    protected function requireAuth()
    {
        if (!AuthController::checkIsLoggedIn()) {
            $this->addFlashMessage('error', 'Bu sayfaya erişmek için giriş yapmalısınız.');
            $this->redirect('/login');
        }
    }

    protected function getCurrentUser()
    {
        return AuthController::getUser();
    }

    protected function isLoggedIn()
    {
        return AuthController::checkIsLoggedIn();
    }

    /**
     * Ajax request olup olmadığını kontrol eder
     */
    protected function isAjax()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }

    /**
     * Sidebar modüllerini getir
     */
    protected function getSidebarModules()
    {
        return $this->qb->table('modules')
                    ->where('show_in_sidebar', '=', true)
                    ->where('enabled', '=', true)
                    ->where('installed', '=', true)
                    ->orderBy('sidebar_order')
                    ->orderBy('name')
                    ->get();
    }


    /**
     * Dinamik sidebar menü yapısını oluştur
     */
    protected function getSidebarMenu()
    {
        
        $menu = [
            [
                'title' => 'Genel',
                'items' => [
                    [
                        'title' => 'Dashboard',
                        'url' => '/dashboard',
                        'icon' => 'solar:widget-5-bold-duotone',
                        'active' => $this->isCurrentUrl('/dashboard') || $this->isCurrentUrl('/')
                    ]
                ]
            ],
            
            [
                'title' => 'Kullanıcılar',
                'items' => [
                    [
                        'title' => 'Kullanıcı Listesi',
                        'url' => '/users',
                        'icon' => 'solar:users-group-rounded-bold-duotone',
                        'active' => $this->isCurrentUrl('/users')
                    ],
                    [
                        'title' => 'Yeni Kullanıcı Ekle',
                        'url' => '/users/create',
                        'icon' => 'solar:user-plus-bold-duotone',
                        'active' => $this->isCurrentUrl('/users/create')
                    ]
                ]
            ],
            
            [
                'title' => 'Sistem',
                'items' => [
                    [
                        'title' => 'Modül Yönetimi',
                        'url' => '/modules',
                        'icon' => 'solar:box-bold-duotone',
                        'active' => $this->isCurrentUrl('/modules'),
                        'submenu' => [
                            [
                                'title' => 'Modül Listesi',
                                'url' => '/modules',
                                'icon' => 'solar:box-bold-duotone',
                                'active' => $this->isCurrentUrl('/modules')
                            ],
                            [
                                'title' => 'Kategoriler',
                                'url' => '/modules/categories',
                                'icon' => 'solar:inbox-archive-line-duotone',
                                'active' => $this->isCurrentUrl('/modules/categories')
                            ],
                            [
                                'title' => 'Yeni Modül',
                                'url' => '/modules/create',
                                'icon' => 'solar:inbox-in-bold-duotone',
                                'active' => $this->isCurrentUrl('/modules/create')
                            ]
                        ]
                    ],
                    [
                        'title' => 'Log Yönetimi',
                        'url' => '/logs',
                        'icon' => 'solar:file-text-bold-duotone',
                        'active' => $this->isCurrentUrl('/logs'),
                        'submenu' => [
                            [
                                'title' => 'Sistem Logları',
                                'url' => '/logs',
                                'active' => $this->isCurrentUrl('/logs')
                            ],
                            [
                                'title' => 'Güvenlik Logları',
                                'url' => '/logs/security',
                                'active' => $this->isCurrentUrl('/logs/security')
                            ]
                        ]
                    ],
                    [
                        'title' => 'Ayarlar',
                        'url' => '/settings',
                        'icon' => 'solar:settings-bold-duotone',
                        'active' => $this->isCurrentUrl('/settings')
                    ]
                ]
            ]
        ];

        // Modül menülerini dinamik olarak ekle
        $sidebarModules = $this->getSidebarModules();
        //  echo "<pre>";
        //  print_r($sidebarModules); // Debug: Yüklenen modülleri konsola yazdır (geliştirme aşamasında)

        if (count($sidebarModules) > 0) {
            $moduleMenuItems = [];
            foreach ($sidebarModules as $module) {
                $moduleUrl = $module['menu_url'] ?: strtolower($module['name']);
                // Başında / yoksa ekle, birden fazla / varsa teke düşür
                $moduleUrl = '/' . ltrim($moduleUrl, '/');
                $moduleUrl = preg_replace('#/+#', '/', $moduleUrl);
                $moduleMenuItems[] = [
                    'title' =>  $module['display_name'] ?? $module['name'],
                    'url' => $moduleUrl,
                    'icon' => $module['icon'] ?: 'solar:box-bold-duotone',
                    'active' => $this->isCurrentUrl($moduleUrl)
                ];
            }

            // Modül menüsünü ekle
            $menu[] = [
                'title' => 'Modüller',
                'items' => $moduleMenuItems
            ];


        }

        return $menu;
    }

    /**
     * Aktif URL kontrolü
     */
    protected function isCurrentUrl($url)
    {
        $currentUrl = $_SERVER['REQUEST_URI'] ?? '';
        
        // Exact match
        if ($currentUrl === $url) {
            return true;
        }
        
        // Startswith match for nested routes
        if ($url !== '/' && strpos($currentUrl, $url) === 0) {
            return true;
        }
        
        return false;
    }
}
