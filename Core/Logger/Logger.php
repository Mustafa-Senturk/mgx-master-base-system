<?php

namespace Core\Logger;

use Models\UserLog;
use Models\User;

/**
 * Logger
 *
 * Uygulama genelinde dosya ve veritabanı tabanlı loglama işlemlerini yöneten singleton sınıf.
 * Kimlik doğrulama, kullanıcı işlemleri, CRUD, sistem, güvenlik ve API loglarını kategorize eder.
 * Log seviyeleri ve kategorileri ENV üzerinden yapılandırılabilir.
 * Dosya boyutu ve log saklama süresi yönetimi içerir.
 *
 * @package Core\Logger
 */
class Logger
{
    /**
     * Log seviyeleri
     */
    const LEVEL_DEBUG = 'debug';      ///< Debug logları için seviye
    const LEVEL_INFO = 'info';        ///< Bilgi logları için seviye
    const LEVEL_WARNING = 'warning';  ///< Uyarı logları için seviye
    const LEVEL_ERROR = 'error';      ///< Hata logları için seviye
    const LEVEL_CRITICAL = 'critical';///< Kritik loglar için seviye

    /**
     * Log kategorileri
     */
    const CATEGORY_AUTH = 'auth';         ///< Kimlik doğrulama işlemleri
    const CATEGORY_USER = 'user';         ///< Kullanıcı işlemleri
    const CATEGORY_CRUD = 'crud';         ///< CRUD işlemleri
    const CATEGORY_SYSTEM = 'system';     ///< Sistem işlemleri
    const CATEGORY_SECURITY = 'security'; ///< Güvenlik olayları
    const CATEGORY_API = 'api';           ///< API işlemleri

    /**
     * @var Logger|null Singleton örneği
     */
    private static $instance = null;

    /**
     * @var array Log yapılandırma ayarları
     */
    private $config;

    /**
     * @var array Aktif log kategorileri
     */
    private $enabledCategories = [];

    /**
     * @var array Aktif log seviyeleri
     */
    private $enabledLevels = [];

    /**
     * Logger constructor.
     * Singleton için private.
     */
    private function __construct()
    {
        $this->loadConfig();
    }

    /**
     * Logger singleton örneğini döndürür.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * ENV dosyasından log yapılandırmasını yükler.
     *
     * @return void
     */
    private function loadConfig()
    {
        $this->config = [
            'enabled' => $_ENV['LOG_ENABLED'] ?? true,
            'file_logging' => $_ENV['LOG_FILE_ENABLED'] ?? true,
            'db_logging' => $_ENV['LOG_DB_ENABLED'] ?? true,
            'log_file_path' => $_ENV['LOG_FILE_PATH'] ?? __DIR__ . '/../../logs/application.log',
            'max_file_size' => $_ENV['LOG_MAX_FILE_SIZE'] ?? 10485760, // 10MB
            'log_retention_days' => $_ENV['LOG_RETENTION_DAYS'] ?? 30,
        ];

        $categories = $_ENV['LOG_CATEGORIES'] ?? 'auth,user,crud,system,security';
        $this->enabledCategories = array_map('trim', explode(',', $categories));

        $levels = $_ENV['LOG_LEVELS'] ?? 'debug,info,warning,error,critical';
        $this->enabledLevels = array_map('trim', explode(',', $levels));
    }

    /**
     * Genel log kaydı oluşturur.
     *
     * @param string $level Log seviyesi
     * @param string $category Log kategorisi
     * @param string $message Log mesajı
     * @param array $context Ek bilgiler
     * @return void
     */
    public function log(string $level, string $category, string $message, array $context = []): void
    {
        if (!$this->shouldLog($level, $category)) {
            return;
        }

        $logData = $this->prepareLogData($level, $category, $message, $context);

        // Dosyaya log
        if ($this->config['file_logging']) {
            $this->writeToFile($logData);
        }

        // Veritabanına log
        if ($this->config['db_logging']) {
            $this->writeToDatabase($logData);
        }
    }

    /**
     * Kimlik doğrulama logu oluşturur.
     *
     * @param string $action İşlem adı
     * @param int|null $userId Kullanıcı ID
     * @param array $context Ek bilgiler
     * @return void
     */
    public function auth(string $action, ?int $userId = null, array $context = []): void
    {
        $message = "Auth action: {$action}";
        
        // Eğer userId parametresi verilmişse bunu context'e de ekle
        if ($userId !== null) {
            $context['target_user_id'] = $userId;
        }
        
        $this->log(self::LEVEL_INFO, self::CATEGORY_AUTH, $message, $context);
    }

    /**
     * Kullanıcı işlemi logu oluşturur.
     *
     * @param string $action İşlem adı
     * @param int|null $userId Kullanıcı ID
     * @param array $context Ek bilgiler
     * @return void
     */
    public function user(string $action, ?int $userId = null, array $context = []): void
    {
        $message = "User action: {$action}";
        
        // Eğer userId parametresi verilmişse bunu context'e de ekle
        if ($userId !== null) {
            $context['target_user_id'] = $userId;
        }
        
        $this->log(self::LEVEL_INFO, self::CATEGORY_USER, $message, $context);
    }

    /**
     * CRUD işlemi logu oluşturur.
     *
     * @param string $operation CRUD işlemi (create, update, delete, vb.)
     * @param string $table Tablo adı
     * @param int|null $recordId Kayıt ID
     * @param array $context Ek bilgiler
     * @return void
     */
    public function crud(string $operation, string $table, ?int $recordId = null, array $context = []): void
    {
        $message = "CRUD operation: {$operation} on {$table}";
        if ($recordId) {
            $context['record_id'] = $recordId;
        }
        $this->log(self::LEVEL_INFO, self::CATEGORY_CRUD, $message, $context);
    }

    /**
     * Güvenlik logu oluşturur.
     *
     * @param string $event Olay adı
     * @param string $level Log seviyesi
     * @param array $context Ek bilgiler
     * @return void
     */
    public function security(string $event, string $level = self::LEVEL_WARNING, array $context = []): void
    {
        $message = "Security event: {$event}";
        $this->log($level, self::CATEGORY_SECURITY, $message, $context);
    }

    /**
     * Sistem logu oluşturur.
     *
     * @param string $message Log mesajı
     * @param string $level Log seviyesi
     * @param array $context Ek bilgiler
     * @return void
     */
    public function system(string $message, string $level = self::LEVEL_INFO, array $context = []): void
    {
        $this->log($level, self::CATEGORY_SYSTEM, $message, $context);
    }

    /**
     * Hata logu oluşturur.
     *
     * @param string $message Log mesajı
     * @param array $context Ek bilgiler
     * @return void
     */
    public function error(string $message, array $context = []): void
    {
        $this->log(self::LEVEL_ERROR, self::CATEGORY_SYSTEM, $message, $context);
    }

    /**
     * Debug logu oluşturur.
     *
     * @param string $message Log mesajı
     * @param array $context Ek bilgiler
     * @return void
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log(self::LEVEL_DEBUG, self::CATEGORY_SYSTEM, $message, $context);
    }

    /**
     * Logun yazılıp yazılmayacağını kontrol eder.
     *
     * @param string $level Log seviyesi
     * @param string $category Log kategorisi
     * @return bool
     */
    private function shouldLog(string $level, string $category): bool
    {
        if (!$this->config['enabled']) {
            return false;
        }

        if (!in_array($category, $this->enabledCategories)) {
            return false;
        }

        if (!in_array($level, $this->enabledLevels)) {
            return false;
        }

        return true;
    }

    /**
     * Log verisini hazırlar.
     *
     * @param string $level Log seviyesi
     * @param string $category Log kategorisi
     * @param string $message Log mesajı
     * @param array $context Ek bilgiler
     * @return array
     */
    private function prepareLogData(string $level, string $category, string $message, array $context): array
    {
        $currentUser = $this->getCurrentUser();
        
        // Kullanıcı ID'sini context'ten veya mevcut oturumdan al
        $userId = $context['user_id'] ?? $context['target_user_id'] ?? $currentUser['id'] ?? null;
        $userName = $currentUser['name'] ?? 'Guest';
        
        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => $level,
            'category' => $category,
            'message' => $message,
            'context' => $context,
            'user_id' => $userId,
            'user_name' => $userName,
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'session_id' => session_id() ?: null,
        ];
    }

    /**
     * Log verisini dosyaya yazar.
     *
     * @param array $logData Log verisi
     * @return void
     */
    private function writeToFile(array $logData): void
    {
        try {
            $logFile = $this->config['log_file_path'];
            if (!str_starts_with($logFile, '/') && !str_contains($logFile, ':')) {
                $logFile = __DIR__ . '/../../' . ltrim($logFile, '/');
            }
            
            $logDir = dirname($logFile);
            
            if (!is_dir($logDir)) {
                if (!mkdir($logDir, 0755, true) && !is_dir($logDir)) {
                    error_log("Logger: Cannot create log directory: {$logDir}");
                    return;
                }
            }

            if (!is_writable($logDir)) {
                error_log("Logger: Log directory is not writable: {$logDir}");
                return;
            }
            
            if (file_exists($logFile) && filesize($logFile) > $this->config['max_file_size']) {
                $this->rotateLogFile($logFile);
            }

            $logLine = $this->formatLogLine($logData);
            $result = file_put_contents($logFile, $logLine . PHP_EOL, FILE_APPEND | LOCK_EX);
            
            if ($result === false) {
                error_log("Logger: Failed to write to log file: {$logFile}");
            }
            
        } catch (\Exception $e) {
            error_log("Logger file write error: " . $e->getMessage());
        }
    }

    /**
     * Log verisini veritabanına yazar.
     *
     * @param array $logData Log verisi
     * @return void
     */
    private function writeToDatabase(array $logData): void
    {
        try {
            UserLog::create([
                'user_id' => $logData['user_id'] ?? null,
                'level' => $logData['level'],
                'category' => $logData['category'],
                'message' => $logData['message'],
                'context' => json_encode($logData['context']),
                'ip_address' => $logData['ip_address'],
                'user_agent' => $logData['user_agent'],
                'request_uri' => $logData['request_uri'],
                'request_method' => $logData['request_method'],
                'session_id' => $logData['session_id'],
                'created_at' => $logData['timestamp']
            ]);
        } catch (\Exception $e) {
            error_log("Logger database write error: " . $e->getMessage());
        }
    }

    /**
     * Log satırını formatlar.
     *
     * @param array $logData Log verisi
     * @return string
     */
    private function formatLogLine(array $logData): string
    {
        $timestamp = $logData['timestamp'];
        $level = strtoupper($logData['level']);
        $category = strtoupper($logData['category']);
        $message = $logData['message'];
        $user = $logData['user_name'] ? "[{$logData['user_name']}]" : '[GUEST]';
        $ip = $logData['ip_address'];
        $uri = $logData['request_uri'];
        
        $contextStr = !empty($logData['context']) ? ' ' . json_encode($logData['context']) : '';
        
        return "[{$timestamp}] {$level}.{$category}: {$user} {$ip} {$uri} - {$message}{$contextStr}";
    }

    /**
     * Log dosyasını döndürür (rotate).
     *
     * @param string $logFile Log dosya yolu
     * @return void
     */
    private function rotateLogFile(string $logFile): void
    {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $rotatedFile = $logFile . ".{$timestamp}";
            
            if (file_exists($logFile)) {
                rename($logFile, $rotatedFile);
            }
            
            $this->cleanOldLogFiles();
        } catch (\Exception $e) {
            error_log("Logger rotation error: " . $e->getMessage());
        }
    }

    /**
     * Eski log dosyalarını temizler.
     *
     * @return void
     */
    private function cleanOldLogFiles(): void
    {
        try {
            $logFile = $this->config['log_file_path'];
            if (!str_starts_with($logFile, '/') && !str_contains($logFile, ':')) {
                $logFile = __DIR__ . '/../../' . ltrim($logFile, '/');
            }
            
            $logDir = dirname($logFile);
            $retentionTime = time() - ($this->config['log_retention_days'] * 24 * 60 * 60);
            
            if (!is_dir($logDir)) {
                return;
            }
            
            $files = glob($logDir . '/*.log.*');
            foreach ($files as $file) {
                if (filemtime($file) < $retentionTime) {
                    unlink($file);
                }
            }
        } catch (\Exception $e) {
            error_log("Logger cleanup error: " . $e->getMessage());
        }
    }

    /**
     * Mevcut oturumdaki kullanıcıyı döndürür.
     *
     * @return array|null Kullanıcı bilgileri veya null
     */
    private function getCurrentUser(): ?array
    {
        // Session başlatılmamışsa başlat
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Session doğrulaması yap
        if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true && isset($_SESSION['user_id'])) {
            return [
                'id' => (int)$_SESSION['user_id'],
                'name' => $_SESSION['user_name'] ?? $_SESSION['user_username'] ?? 'Unknown',
                'email' => $_SESSION['user_email'] ?? null,
            ];
        }

        return null;
    }

    /**
     * İstemci IP adresini döndürür.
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

    /**
     * Log yapılandırmasını günceller.
     *
     * @param array $config Yeni yapılandırma
     * @return void
     */
    public function updateConfig(array $config): void
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Aktif log kategorilerini günceller.
     *
     * @param array $categories Kategori listesi
     * @return void
     */
    public function setEnabledCategories(array $categories): void
    {
        $this->enabledCategories = $categories;
    }

    /**
     * Aktif log seviyelerini günceller.
     *
     * @param array $levels Seviye listesi
     * @return void
     */
    public function setEnabledLevels(array $levels): void
    {
        $this->enabledLevels = $levels;
    }

    /**
     * Aktif log kategorilerini döndürür.
     *
     * @return array
     */
    public function getEnabledCategories(): array
    {
        return $this->enabledCategories;
    }

    /**
     * Aktif log seviyelerini döndürür.
     *
     * @return array
     */
    public function getEnabledLevels(): array
    {
        return $this->enabledLevels;
    }
}
