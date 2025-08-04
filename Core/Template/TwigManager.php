<?php

namespace Core\Template;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Extension\DebugExtension;
use Twig\TwigFunction;

class TwigManager
{
    private static $twig = null;
    private static $loader = null;

    public static function initialize($templatesPath = null, $options = [])
    {
        if (self::$twig === null) {
            // Templates klasörünü belirle
            $templatesPath = $templatesPath ?: __DIR__ . '/../../Templates';
            
            // Loader'ı oluştur
            self::$loader = new FilesystemLoader($templatesPath);
            
            // Varsayılan seçenekler
            $defaultOptions = [
                'cache' => __DIR__ . '/../../cache/twig',
                'debug' => getenv('APP_DEBUG') === 'true',
                'auto_reload' => getenv('APP_ENV') === 'local',
                'strict_variables' => false,
            ];
            if (getenv('APP_DEBUG') == 'true') {
                $defaultOptions['debug'] = true;
                $defaultOptions['cache'] = false; // Debug modunda cache kullanma
                $options['cache'] = false; // Debug modunda cache kullanma
            }

            // Seçenekleri birleştir
            $options = array_merge($defaultOptions, $options);
            
            // Cache klasörünü oluştur
            if (!is_dir($options['cache']) && (getenv('APP_DEBUG') === 'false')) {
                mkdir($options['cache'], 0755, true);
            }
            
            // Twig environment'ını oluştur
            self::$twig = new Environment(self::$loader, $options);
            
            // Debug modundaysa DebugExtension'ı ekle
            if ($options['debug']) {
                self::$twig->addExtension(new DebugExtension());
            }
            
            // Global değişkenleri ekle
            self::addGlobalVariables();
            
            // Custom fonksiyonları ekle
            self::addCustomFunctions();
            
            // Custom filter'ları ekle
            self::addCustomFilters();
        }

        return self::$twig;
    }

    public static function getTwig()
    {
        if (self::$twig === null) {
            self::initialize();
        }
        
        return self::$twig;
    }

    public static function render($template, $variables = [])
    {
        return self::getTwig()->render($template, $variables);
    }

    public static function addPath($path, $namespace = FilesystemLoader::MAIN_NAMESPACE)
    {
        if (self::$loader) {
            self::$loader->addPath($path, $namespace);
        }
    }

    private static function addGlobalVariables()
    {
        self::$twig->addGlobal('app', [
            'name' => getenv('APP_NAME') ?: 'MgxR1',
            'env' => getenv('APP_ENV') ?: 'local',
            'debug' => getenv('APP_DEBUG') === 'true',
            'url' => self::getBaseUrl(),
        ]);

        self::$twig->addGlobal('current_year', date('Y'));
        self::$twig->addGlobal('current_date', date('Y-m-d'));
        self::$twig->addGlobal('current_datetime', date('Y-m-d H:i:s'));
    }

    private static function addCustomFunctions()
    {
        // URL oluşturma fonksiyonu
        self::$twig->addFunction(new \Twig\TwigFunction('url', function ($path = '') {
            return self::getBaseUrl() . '/' . ltrim($path, '/');
        }));
        // Base URL oluşturma fonksiyonu
        self::$twig->addFunction(new \Twig\TwigFunction('base_url', function ($path = '') {
            return self::getBaseUrl() . '/' . ltrim($path, '/');
        }));

        // Asset URL fonksiyonu
        self::$twig->addFunction(new \Twig\TwigFunction('asset', function ($path) {
            return self::getBaseUrl() . '/assets/' . ltrim($path, '/');
        }));
        self::$twig->addFunction(new \Twig\TwigFunction('admin_asset', function ($path) {
            return self::getBaseUrl() . '/Templates/admin/assets/' . ltrim($path, '/');
        }));

        // CSRF token fonksiyonu (gelecekte kullanılabilir)
        self::$twig->addFunction(new \Twig\TwigFunction('csrf_token', function () {
            return bin2hex(random_bytes(32));
        }));

        // Route fonksiyonu (basit versiyon)
        self::$twig->addFunction(new \Twig\TwigFunction('route', function ($name, $params = []) {
            // Bu fonksiyon router ile entegre edilebilir
            return '#route-' . $name;
        }));
    }

    private static function addCustomFilters()
    {
        // JSON decode filter'ı
        self::$twig->addFilter(new \Twig\TwigFilter('json_decode', function ($json) {
            return json_decode($json, true);
        }));

        // JSON encode filter'ı da ekleyelim
        self::$twig->addFilter(new \Twig\TwigFilter('json_encode', function ($data) {
            return json_encode($data, JSON_UNESCAPED_UNICODE);
        }));
    }

    private static function getBaseUrl()
    {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = dirname($script);
        
        return $protocol . '://' . $host . ($dir === '/' ? '' : $dir);
    }

    public static function clearCache()
    {
        $cacheDir = __DIR__ . '/../../cache/twig';
        if (is_dir($cacheDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($cacheDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                $todo($fileinfo->getRealPath());
            }
        }
    }
}
