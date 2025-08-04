<?php

namespace Core\Helpers;

class JsonLogger
{
    private static $logFile = 'logs/debug.json';
    
    public static function log($level, $message, $data = [])
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => $level,
            'message' => $message,
            'data' => $data,
            'memory_usage' => memory_get_usage(true),
            'php_version' => PHP_VERSION
        ];
        
        // Mevcut log dosyasını oku
        $logFilePath = __DIR__ . '/../../' . self::$logFile;
        $logs = [];
        
        if (file_exists($logFilePath)) {
            $content = file_get_contents($logFilePath);
            if (!empty($content)) {
                $logs = json_decode($content, true) ?: [];
            }
        }
        
        // Yeni log'u ekle
        $logs[] = $logEntry;
        
        // Son 100 log'u tut (dosya boyutunu sınırla)
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        // Dosyaya yaz
        $directory = dirname($logFilePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        file_put_contents($logFilePath, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    public static function info($message, $data = [])
    {
        self::log('INFO', $message, $data);
    }
    
    public static function error($message, $data = [])
    {
        self::log('ERROR', $message, $data);
    }
    
    public static function debug($message, $data = [])
    {
        self::log('DEBUG', $message, $data);
    }
    
    public static function warning($message, $data = [])
    {
        self::log('WARNING', $message, $data);
    }
    
    public static function clear()
    {
        $logFilePath = __DIR__ . '/../../' . self::$logFile;
        if (file_exists($logFilePath)) {
            unlink($logFilePath);
        }
    }
}
