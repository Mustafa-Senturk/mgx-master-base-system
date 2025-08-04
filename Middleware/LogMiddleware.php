<?php 

namespace Middleware;

use Mgx\Router\Request;
use Mgx\Router\MiddlewareInterface;
use Core\Logger\Logger;

/**
 * LogMiddleware
 *
 * Tüm HTTP isteklerini loglar. İstek başlangıcı, bitişi ve süresi ile ilgili detayları kaydeder.
 * Ayrıca yavaş istekleri tespit edip uyarı logu oluşturur.
 * Sistem loglarının merkezi olarak tutulmasını sağlar.
 */
class LogMiddleware implements MiddlewareInterface
{
    /**
     * @var Logger Uygulama logger örneği
     */
    private $logger;

    /**
     * LogMiddleware constructor.
     * Logger örneğini başlatır.
     */
    public function __construct()
    {
        $this->logger = Logger::getInstance();
    }

    /**
     * Middleware ana işlemi. İstek başladığında ve tamamlandığında log kaydı oluşturur.
     *
     * @param Request $request HTTP isteği nesnesi
     * @param callable $next Sonraki middleware veya handler
     * @return mixed Handler'ın döndürdüğü response
     */
    public function handle(Request $request, callable $next): mixed
    {
        $startTime = microtime(true);
        $method = $request->method();
        $uri = $request->uri();
        $ip = $this->getClientIp();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Request'i işle
        $response = $next($request);

        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000, 2); // milisaniye

        /**
         * İstek bitiş logu (sadece önemli istekleri logla)
         * @var float $endTime İstek bitiş zamanı (microtime)
         * @var float $duration İstek süresi (ms)
         * @var int $memory_usage Zirve bellek kullanımı (byte)
         * @var string $response_type Handler'ın döndürdüğü veri tipi
         */
        
        // Sadece önemli istekleri logla (admin sayfaları, API, uzun sürenler)
        $shouldLog = $this->shouldLogRequest($uri, $duration, $method);
        
        if ($shouldLog) {
            $this->logger->system("Request completed: {$method} {$uri}", Logger::LEVEL_INFO, [
                'method' => $method,
                'uri' => $uri,
                'ip' => $ip,
                'duration_ms' => $duration,
                'memory_usage' => memory_get_peak_usage(true),
                'response_type' => gettype($response),
                'user_id' => $_SESSION['user_id'] ?? null
            ]);
        }

        /**
         * Yavaş istek logu (1 saniyeden uzun sürenler)
         * @var float $duration İstek süresi (ms)
         */
        if ($duration > 1000) { // 1 saniyeden uzun
            $this->logger->system("Slow request detected: {$method} {$uri}", Logger::LEVEL_WARNING, [
                'duration_ms' => $duration,
                'uri' => $uri,
                'ip' => $ip,
                'user_id' => $_SESSION['user_id'] ?? null,
                'memory_usage' => memory_get_peak_usage(true)
            ]);
        }

        // Şüpheli aktiviteleri logla
        $this->detectSuspiciousActivity($method, $uri, $ip, $userAgent, $duration);

        return $response;
    }

    /**
     * İstemcinin IP adresini döndürür.
     *
     * HTTP proxy ve CDN arkasında doğru IP'yi bulmak için çeşitli header'ları kontrol eder.
     *
     * @return string İstemci IP adresi
     */
    private function getClientIp(): string
    {
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'
        ];
        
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

    /**
     * İsteğin loglanıp loglanmayacağını belirler.
     *
     * @param string $uri İstek URI'si
     * @param float $duration İstek süresi (ms)
     * @param string $method HTTP metodu
     * @return bool
     */
    private function shouldLogRequest(string $uri, float $duration, string $method): bool
    {
        // Admin sayfalarını her zaman logla
        if (str_contains($uri, '/admin')) {
            return true;
        }

        // API isteklerini logla
        if (str_contains($uri, '/api')) {
            return true;
        }

        // POST, PUT, DELETE isteklerini logla
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            return true;
        }

        // Yavaş istekleri logla (500ms üzeri)
        if ($duration > 500) {
            return true;
        }

        // Static dosyaları loglama
        if (preg_match('/\.(css|js|jpg|jpeg|png|gif|ico|svg|woff|woff2|ttf)$/i', $uri)) {
            return false;
        }

        // Normal GET isteklerini loglama (log spam'i önlemek için)
        return false;
    }

    /**
     * Şüpheli aktiviteleri tespit eder ve güvenlik logu oluşturur.
     *
     * @param string $method HTTP metodu
     * @param string $uri İstek URI'si
     * @param string $ip IP adresi
     * @param string $userAgent User agent
     * @param float $duration İstek süresi
     * @return void
     */
    private function detectSuspiciousActivity(string $method, string $uri, string $ip, string $userAgent, float $duration): void
{
   $suspiciousPatterns = [
    // SQL injection denemeleri
    '/(\bSELECT\b|\bUNION\b|\bINSERT\b|\bDELETE\b|\bDROP\b)/i',

    // XSS denemeleri
    '/(<script|javascript:|onload=|onerror=)/i',

    // Path traversal (GÜNCELLENDİ)
    '/(\.\.\/|\.\\|\.%2f|\.%5c)/i',

    // Command injection (GÜNCELLENDİ)
    '/(\||;|`|\$\(|\$\{)/i'
];

    $suspiciousFound = false;
    $attackType = 'unknown';

    foreach ($suspiciousPatterns as $pattern) {
        if (preg_match($pattern, $uri) || preg_match($pattern, urldecode($uri))) {
            $suspiciousFound = true;

            if (str_contains($pattern, 'SELECT|UNION')) {
                $attackType = 'sql_injection';
            } elseif (str_contains($pattern, 'script|javascript')) {
                $attackType = 'xss_attempt';
            } elseif (str_contains($pattern, '\.\.')) {
                $attackType = 'path_traversal';
            } elseif (str_contains($pattern, '\|')) {
                $attackType = 'command_injection';
            }

            break;
        }
    }

    // Şüpheli user agent kontrolü
    $suspiciousUserAgents = [
        'sqlmap', 'nikto', 'nmap', 'masscan', 'zap', 'burp',
        'curl', 'wget', 'python-requests', 'php', 'perl'
    ];

    foreach ($suspiciousUserAgents as $agent) {
        if (stripos($userAgent, $agent) !== false) {
            $suspiciousFound = true;
            $attackType = 'suspicious_tool';
            break;
        }
    }

    // Aşırı hızlı istekler (bot/spam)
    if ($this->checkRateLimit($ip)) {
        $suspiciousFound = true;
        $attackType = 'rate_limit_exceeded';
    }

    // Şüpheli aktivite tespit edilirse logla
    if ($suspiciousFound) {
        $this->logger->security("Suspicious activity detected", Logger::LEVEL_WARNING, [
            'attack_type' => $attackType,
            'method' => $method,
            'uri' => $uri,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'duration_ms' => $duration,
            'user_id' => $_SESSION['user_id'] ?? null,
            'threat_level' => $this->getThreatLevel($attackType)
        ]);
    }
}


    /**
     * Rate limit kontrolü yapar.
     *
     * @param string $ip IP adresi
     * @return bool
     */
    private function checkRateLimit(string $ip): bool
    {
        // Basit rate limiting - gerçek uygulamada Redis/Memcached kullanılmalı
        $cacheFile = sys_get_temp_dir() . '/rate_limit_' . md5($ip);
        $now = time();
        $window = 60; // 1 dakika
        $maxRequests = 60; // Dakikada maksimum 60 istek

        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true);
            if ($data && $data['window'] > ($now - $window)) {
                $data['count']++;
                file_put_contents($cacheFile, json_encode($data));
                return $data['count'] > $maxRequests;
            }
        }

        // Yeni window başlat
        file_put_contents($cacheFile, json_encode([
            'window' => $now,
            'count' => 1
        ]));

        return false;
    }

    /**
     * Saldırı türüne göre tehdit seviyesi belirler.
     *
     * @param string $attackType Saldırı türü
     * @return string
     */
    private function getThreatLevel(string $attackType): string
    {
        return match($attackType) {
            'sql_injection', 'command_injection' => 'high',
            'xss_attempt', 'path_traversal' => 'medium',
            'suspicious_tool' => 'medium',
            'rate_limit_exceeded' => 'low',
            default => 'unknown'
        };
    }
}