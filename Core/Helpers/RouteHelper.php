<?php

namespace Core\Helpers;

class RouteHelper
{
    /**
     * ENV dosyasından admin prefix'i al
     */
    public static function getAdminPrefix()
    {
        static $prefix = null;
        
        // Cache'den dön eğer daha önce hesaplandıysa
        if ($prefix !== null) {
            return $prefix;
        }
        
        $prefix = getenv('SYS_ADMIN_PREFIX');
        
        // Varsayılan değer
        if (empty($prefix)) {
            $prefix = '/admin';
        }
        
        // Prefix'in başında / olduğundan emin ol
        if (strpos($prefix, '/') !== 0) {
            $prefix = '/' . $prefix;
        }
        
        // Sonunda / olmamalı (root hariç)
        if ($prefix !== '/' && substr($prefix, -1) === '/') {
            $prefix = rtrim($prefix, '/');
        }
        
        return $prefix;
    }

    /**
     * Admin route URL'i oluştur
     */
    public static function adminRoute($path = '')
    {
        $prefix = self::getAdminPrefix();
        $path = ltrim($path, '/');
        
        return $prefix . ($path ? '/' . $path : '');
    }

    /**
     * Modül admin route URL'i oluştur
     */
    public static function moduleAdminRoute($moduleName, $path = '')
    {
        $moduleName = strtolower($moduleName);
        $path = ltrim($path, '/');
        
        $baseRoute = self::adminRoute($moduleName);
        
        return $baseRoute . ($path ? '/' . $path : '');
    }

    /**
     * Public modül route URL'i oluştur
     */
    public static function moduleRoute($moduleName, $path = '')
    {
        $moduleName = strtolower($moduleName);
        $path = ltrim($path, '/');
        
        return '/' . $moduleName . ($path ? '/' . $path : '');
    }

    /**
     * Route prefix'lerini normalize et
     */
    public static function normalizePrefix($prefix)
    {
        if (empty($prefix)) {
            return '';
        }
        
        // Başında / olduğundan emin ol
        if (strpos($prefix, '/') !== 0) {
            $prefix = '/' . $prefix;
        }
        
        // Sonunda / olmamalı
        if (strlen($prefix) > 1 && substr($prefix, -1) === '/') {
            $prefix = rtrim($prefix, '/');
        }
        
        return $prefix;
    }
}
