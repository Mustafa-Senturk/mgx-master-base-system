<?php
namespace Middleware;

use Mgx\Router\Request;
use Mgx\Router\MiddlewareInterface;
use Controllers\AuthController;
use Core\Logger\Logger;

/**
 * AuthMiddleware
 *
 * Bu middleware, kullanıcının kimlik doğrulamasını kontrol eder.
 * Eğer kullanıcı giriş yapmamışsa login sayfasına yönlendirir.
 * Session timeout ve "remember me" token kontrolü içerir.
 * Tüm isteklerde güvenlik ve kimlik doğrulama logları tutar.
 */
class AuthMiddleware implements MiddlewareInterface
{
    /**
     * @var Logger Uygulama logger örneği
     */
    private $logger;

    /**
     * AuthMiddleware constructor.
     * Logger örneğini başlatır.
     */
    public function __construct()
    {
        $this->logger = Logger::getInstance();
    }

    /**
     * İstek geldiğinde çalışır. Kullanıcı oturumunu ve kimliğini kontrol eder.
     *
     * @param Request $request HTTP isteği
     * @param callable $next Sonraki middleware veya handler
     * @return mixed
     */
    public function handle(Request $request, callable $next): mixed
    {
        // Session başlat (eğer başlatılmamışsa)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $currentUrl = $_SERVER['REQUEST_URI'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip = $this->getClientIp();

        // Kullanıcının giriş yapıp yapmadığını kontrol et
        if (!$this->isAuthenticated()) {
            // Güvenlik logu: Yetkisiz erişim denemesi
            $this->logger->security('Unauthorized access attempt', Logger::LEVEL_WARNING, [
                'url' => $currentUrl,
                'ip' => $ip,
                'user_agent' => $userAgent,
                'method' => $_SERVER['REQUEST_METHOD'] ?? ''
            ]);

            // Giriş yapılmamışsa, şu anki URL'i kaydet (giriş sonrası dönmek için)
            if ($currentUrl && $currentUrl !== '/login' && $currentUrl !== '/logout') {
                $_SESSION['intended_url'] = $currentUrl;
            }

            // Login sayfasına yönlendir
            http_response_code(302);
            header('Location: /login');
            exit;
        }

        // Kullanıcı bilgilerini request'e ekle
        $currentUser = AuthController::getUser();
        $request->set('user', $currentUser);
        $request->set('authenticated', true);

        // Başarılı kimlik doğrulama logu
        $this->logger->auth('Authenticated request', $currentUser['id'] ?? null, [
            'url' => $currentUrl,
            'method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'user_name' => $currentUser['name'] ?? ''
        ]);

        return $next($request);
    }

    /**
     * Kullanıcının oturumunun geçerli olup olmadığını kontrol eder.
     *
     * @return bool
     */
    private function isAuthenticated(): bool
    {
        // Session kontrolü
        if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
            // Session timeout kontrolü (opsiyonel - 2 saat)
            $loginTime = $_SESSION['login_time'] ?? 0;
            $sessionTimeout = 2 * 60 * 60; // 2 saat (saniye cinsinden)
            
            if ((time() - $loginTime) > $sessionTimeout) {
                // Session süresi dolmuş
                $this->logger->auth('Session timeout', $_SESSION['user_id'] ?? null, [
                    'login_time' => $loginTime,
                    'current_time' => time(),
                    'session_duration' => time() - $loginTime
                ]);
                
                $this->destroySession();
                return false;
            }

            return true;
        }

        // Remember me cookie kontrolü
        if (isset($_COOKIE['remember_token'])) {
            $tokenValid = $this->validateRememberToken($_COOKIE['remember_token']);
            
            if (!$tokenValid) {
                $this->logger->security('Invalid remember token used', Logger::LEVEL_WARNING, [
                    'token' => substr($_COOKIE['remember_token'], 0, 10) . '...',
                    'ip' => $this->getClientIp()
                ]);
            }
            
            return $tokenValid;
        }

        return false;
    }

    /**
     * Remember me token doğrulaması yapar.
     *
     * @param string $token
     * @return bool
     */
    private function validateRememberToken($token): bool
    {
        // Gerçek uygulamada bu token veritabanında saklanıp kontrol edilmeli
        // Şimdilik basit bir doğrulama yapalım
        if (strlen($token) === 64) { 
            // Token'ı kullanarak session'ı yeniden oluştur
            // Bu örnek için güvenlik nedeniyle kapalı
            $this->logger->security('Remember token validation attempted', Logger::LEVEL_INFO, [
                'token_length' => strlen($token),
                'token_preview' => substr($token, 0, 10) . '...'
            ]);
            return false; // Güvenlik için şimdilik kapalı
        }
        return false;
    }

    /**
     * Kullanıcı oturumunu sonlandırır ve session değişkenlerini temizler.
     */
    private function destroySession(): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        
        // Session yok etme logu
        $this->logger->auth('Session destroyed', $userId, [
            'reason' => 'timeout_or_manual_logout'
        ]);

        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
        unset($_SESSION['user_email']);
        unset($_SESSION['user_username']);
        unset($_SESSION['authenticated']);
        unset($_SESSION['login_time']);
    }

    /**
     * İstemcinin IP adresini döndürür.
     *
     * @return string
     */
    private function getClientIp(): string
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
                   'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}