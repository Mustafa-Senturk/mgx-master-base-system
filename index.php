<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug sabiti tanımla
define('DEBUG_MODULES', true);

require_once __DIR__ . '/vendor/autoload.php';
use Core\EnvLoader;
use Core\Database\DatabaseManager;
use Core\Template\TwigManager;

use Mgx\Router\Router;

EnvLoader::load();
use Router\MainRouter;
// Session başlat kontrol ederek 
if (!isset($_SESSION)) {
    session_start();
}

// Environment değişkenlerini yükle


// Veritabanını başlat
try {
    DatabaseManager::initialize();
} catch (\Exception $e) {
    // Veritabanı bağlantı hatası durumunda basit hata sayfası göster
    if (getenv('APP_DEBUG') === 'true') {
        die('Database Error: ' . $e->getMessage() .
            "<br>File: " . $e->getFile() . "<br>Satır:  " . $e->getLine() .
            "<pre>" . $e->getTraceAsString() . "</pre>");
    } else {
        die('Sistem geçici olarak kullanım dışı. Lütfen daha sonra tekrar deneyiniz.');
    }
}

// Twig şablon motorunu başlat
TwigManager::initialize();

// Router instance oluştur ve dispatch et
try {
    $mainRouter = new MainRouter();
    $routes = $mainRouter->getRouter();

  
 
    $result = $mainRouter->dispatch();
    
    if ($result) {
        echo $result;
    }
    // echo "<!-- Router işlemi başarılı --><pre>";
    // print_r($routes);

} catch (\Exception $e) {
    echo "Router Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    if (getenv('APP_DEBUG') === 'true') {
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
}


// Burada örnek olarak bir yapı tanımlı olduğunu varsayıyoruz


