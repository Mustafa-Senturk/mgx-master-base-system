<?php

namespace Core\Locale;

class LocaleManager
{
    private static $instance = null;
    private $currentLocale;
    private $defaultLocale = 'tr';
    private $supportedLocales = [
        'tr' => 'Türkçe',
        'en' => 'English', 
        'de' => 'Deutsch',
        'fr' => 'Français',
        'es' => 'Español'
    ];
    
    private function __construct()
    {
        $this->initializeLocale();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Dil başlatma - session, cookie ve browser tercihlerini kontrol et
     */
    private function initializeLocale()
    {
        // 1. URL parametresinden dil al
        if (isset($_GET['lang']) && $this->isValidLocale($_GET['lang'])) {
            $this->setCurrentLocale($_GET['lang'], true);
            return;
        }
        
        // 2. Session'dan dil al
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        if (isset($_SESSION['locale']) && $this->isValidLocale($_SESSION['locale'])) {
            $this->currentLocale = $_SESSION['locale'];
            return;
        }
        
        // 3. Cookie'den dil al
        if (isset($_COOKIE['locale']) && $this->isValidLocale($_COOKIE['locale'])) {
            $this->setCurrentLocale($_COOKIE['locale'], true);
            return;
        }
        
        // 4. Browser dilini al
        $browserLocale = $this->getBrowserPreferredLocale();
        if ($browserLocale) {
            $this->setCurrentLocale($browserLocale, true);
            return;
        }
        
        // 5. Varsayılan dili kullan
        $this->currentLocale = $this->defaultLocale;
    }
    
    /**
     * Mevcut dili al
     */
    public function getCurrentLocale(): string
    {
        return $this->currentLocale;
    }    /**
     * Varsayılan dili al
     */
    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }
    
    /**
     * Desteklenen dilleri al
     */
    public function getSupportedLocales(): array
    {
        return $this->supportedLocales;
    }
    
    /**
     * Dil ayarla
     */
    public function setCurrentLocale($locale, $persistent = false)
    {
        if (!$this->isValidLocale($locale)) {
            throw new \InvalidArgumentException("Unsupported locale: $locale");
        }
        
        $this->currentLocale = $locale;
        
        if ($persistent) {
            // Session'a kaydet
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['locale'] = $locale;
            
            // Cookie'ye kaydet (30 gün)
            setcookie('locale', $locale, time() + (30 * 24 * 60 * 60), '/');
        }
    }
    
        /**
     * Dil geçerli mi kontrol et
     */
    public function isValidLocale($locale): bool
    {
        return array_key_exists($locale, $this->supportedLocales);
    }
    
    /**
     * Browser'ın tercih ettiği dili al
     */
    private function getBrowserPreferredLocale()
    {
        if (!isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            return null;
        }
        
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        $languages = explode(',', $acceptLanguage);
        
        foreach ($languages as $language) {
            $locale = trim(strtolower(substr($language, 0, 2)));
            if ($this->isValidLocale($locale)) {
                return $locale;
            }
        }
        
        return null;
    }
    
    /**
     * Dil URL parametresi ile birlikte URL oluştur
     */

    public function createLocalizedUrl($url, $locale = null)
    {
        $locale = $locale ?? $this->getCurrentLocale();
        
        // URL'de zaten lang parametresi var mı kontrol et
        $urlParts = parse_url($url);
        $query = [];
        
        if (isset($urlParts['query'])) {
            parse_str($urlParts['query'], $query);
        }
        
        $query['lang'] = $locale;
        
        $newUrl = $urlParts['path'] ?? '/';
        if (!empty($query)) {
            $newUrl .= '?' . http_build_query($query);
        }
        
        return $newUrl;
    }
    
    /**
     * Dil değiştirme URL'leri oluştur
    */

    public function getLanguageSwitchUrls($currentUrl = null)
    {
        $currentUrl = $currentUrl ?? $_SERVER['REQUEST_URI'] ?? '/';
        $urls = [];
        
        foreach ($this->supportedLocales as $locale => $name) {
            $urls[$locale] = [
                'name' => $name,
                'url' => $this->createLocalizedUrl($currentUrl, $locale),
                'current' => $locale === $this->getCurrentLocale()
            ];
        }
        
        return $urls;
    }
    
    /**
     * Statik yardımcı metodlar
     */

    public static function get(): string
    {
        return self::getInstance()->getCurrentLocale();
    }
    
    public static function set($locale, $persistent = false): void
    {
        self::getInstance()->setCurrentLocale($locale, $persistent);
    }
    
    public static function default(): string
    {
        return self::getInstance()->getDefaultLocale();
    }
    
    public static function supported(): array
    {
        return self::getInstance()->getSupportedLocales();
    }
    
    public static function isValid($locale): bool
    {
        return self::getInstance()->isValidLocale($locale);
    }
}
