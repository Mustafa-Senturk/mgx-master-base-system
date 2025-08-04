<?php

namespace Models;

use Mgx\Slimdb\Model;

class UserLog extends Model
{
    protected static $table = 'user_logs';
    
    protected static $fillable = [
        'user_id',
        'level',
        'category',
        'message',
        'context',
        'ip_address',
        'user_agent',
        'request_uri',
        'request_method',
        'session_id'
    ];

    /**
     * Log seviyesine göre filtreleme
     */
    public static function byLevel(string $level)
    {
        return static::builder()->where('level', '=', $level);
    }

    /**
     * Kategoriye göre filtreleme
     */
    public static function byCategory(string $category)
    {
        return static::builder()->where('category', '=', $category);
    }

    /**
     * Kullanıcıya göre filtreleme
     */
    public static function byUser(int $userId)
    {
        return static::builder()->where('user_id', '=', $userId);
    }

    /**
     * Tarih aralığına göre filtreleme
     */
    public static function betweenDates(string $startDate, string $endDate)
    {
        return static::builder()
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<=', $endDate);
    }

    /**
     * Son N günün logları
     */
    public static function lastDays(int $days = 7)
    {
        $startDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        return static::builder()->where('created_at', '>=', $startDate);
    }

    /**
     * ID'ye göre log getir
     */
    public static function findById(int $id)
    {
        return static::builder()->where('id', '=', $id)->first();
    }

    /**
     * Son log kaydını getir
     */
    public static function lastLog()
    {
        return static::builder()->orderBy('id', 'DESC')->first();
    }

    /**
     * Limitli log kaydı getir
     */
    public static function limitLogs(int $limit = 10)
    {
        return static::builder()->orderBy('id', 'DESC')->limit($limit)->get();
    }

    /**
     * Sıralı log kaydı getir
     */
    public static function orderBy(string $column, string $direction = 'ASC')
    {
        return static::builder()->orderBy($column, $direction);
    }

    /**
     * Log seviyesine göre renk döndür (UI için)
     */
    public function getLevelColorAttribute(): string
    {
        return match($this->getAttribute('level')) {
            'debug' => 'secondary',
            'info' => 'info',
            'warning' => 'warning', 
            'error' => 'danger',
            'critical' => 'dark',
            default => 'light'
        };
    }

    /**
     * Kategoriye göre ikon döndür (UI için)
     */
    public function getCategoryIconAttribute(): string
    {
        return match($this->getAttribute('category')) {
            'auth' => 'fas fa-sign-in-alt',
            'user' => 'fas fa-user',
            'crud' => 'fas fa-edit',
            'security' => 'fas fa-shield-alt',
            'system' => 'fas fa-cog',
            'api' => 'fas fa-code',
            default => 'fas fa-circle'
        };
    }

    /**
     * Context JSON'ını decode et
     */
    public function getContextArrayAttribute(): ?array
    {
        $context = $this->getAttribute('context');
        if (is_string($context)) {
            return json_decode($context, true);
        }
        return $context;
    }

    /**
     * User relationship (eğer user_id varsa)
     */
    public function getUser(): ?array
    {
        $userId = $this->getAttribute('user_id');
        if ($userId) {
            $user = \Models\User::find($userId);
            if ($user) {
                // User objesini array'e çevir
                return [
                    'id' => $user->getAttribute('id'),
                    'username' => $user->getAttribute('username'),
                    'email' => $user->getAttribute('email'),
                    'first_name' => $user->getAttribute('first_name'),
                    'last_name' => $user->getAttribute('last_name'),
                    'name' => $user->getFullName() ?: $user->getAttribute('username'), // getFullName() metodunu kullan
                    'role' => $user->getAttribute('role') ?? 'user',
                    'is_active' => $user->getAttribute('is_active'),
                    'is_admin' => $user->getAttribute('is_admin'),
                    'last_login_at' => $user->getAttribute('last_login_at'),
                    'created_at' => $user->getAttribute('created_at'),
                    'updated_at' => $user->getAttribute('updated_at')
                ];
            }
        }
        return null;
    }

    /**
     * User name getter (template için)
     */
    public function getUserAttribute(): ?array
    {
        return $this->getUser();
    }

    /**
     * Level color getter (template için)
     */
    public function getLevelColor(): string
    {
        return match($this->getAttribute('level')) {
            'debug' => 'secondary',
            'info' => 'info',
            'warning' => 'warning', 
            'error' => 'danger',
            'critical' => 'dark',
            default => 'light'
        };
    }

    /**
     * Category icon getter (template için)
     */
    public function getCategoryIcon(): string
    {
        return match($this->getAttribute('category')) {
            'auth' => 'fas fa-sign-in-alt',
            'user' => 'fas fa-user',
            'crud' => 'fas fa-edit',
            'security' => 'fas fa-shield-alt',
            'system' => 'fas fa-cog',
            'api' => 'fas fa-code',
            default => 'fas fa-circle'
        };
    }

    /**
     * Formatted tarih
     */
    public function getFormattedDateAttribute(): string
    {
        $date = $this->getAttribute('created_at');
        if ($date) {
            return date('d.m.Y H:i:s', strtotime($date));
        }
        return '';
    }

    /**
     * Logger tarafından kullanılan create metodu (override)
     */
    public static function create(array $data): self
    {
        try {
            $instance = new static();
            foreach ($data as $key => $value) {
                $instance->setAttribute($key, $value);
            }
            
            $instance->save();
            return $instance;
        } catch (\Exception $e) {
            error_log("UserLog create error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Array access için magic getter
     */
    public function __get($key)
    {
        // Özel getter'lar
        if ($key === 'user') {
            return $this->getUser();
        } elseif ($key === 'level_color') {
            return $this->getLevelColor();
        } elseif ($key === 'category_icon') {
            return $this->getCategoryIcon();
        } elseif ($key === 'formatted_context') {
            return $this->getFormattedContext();
        }
        
        // Normal attribute access
        return $this->getAttribute($key);
    }

    /**
     * Context'i formatlanmış şekilde döndür (Twig için)
     */
    public function getFormattedContext(): string
    {
        $context = $this->getAttribute('context');
        if (!$context) {
            return 'Context verisi bulunmuyor.';
        }
        
        $decoded = is_string($context) ? json_decode($context, true) : $context;
        if (!$decoded) {
            return $context; // Ham veriyi döndür
        }
        
        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Array access için magic isset
     */
    public function __isset($key)
    {
        return $this->getAttribute($key) !== null;
    }
     /**
     * İstatistikler için yardımcı metodlar
     */
    public static function getStatsForPeriod(string $period = '7days'): array
    {
        $query = self::query();
        
        switch($period) {
            case '24hours':
                $query->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-1 day')));
                break;
            case '7days':
                $query->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-7 days')));
                break;
            case '30days':
                $query->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-30 days')));
                break;
        }

        $total = $query->count();
        
        // Level istatistikleri
        $levelStats = [];
        $levelQuery = self::query();
        if ($period !== 'all') {
            switch($period) {
                case '24hours':
                    $levelQuery->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-1 day')));
                    break;
                case '7days':
                    $levelQuery->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-7 days')));
                    break;
                case '30days':
                    $levelQuery->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-30 days')));
                    break;
            }
        }
        
        $levelResults = $levelQuery->select(['level', 'COUNT(*) as count'])
            ->groupBy('level')
            ->get();
            
        foreach ($levelResults as $result) {
            $levelStats[$result['level']] = (int)$result['count'];
        }
        
        // Category istatistikleri
        $categoryStats = [];
        $categoryQuery = self::query();
        if ($period !== 'all') {
            switch($period) {
                case '24hours':
                    $categoryQuery->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-1 day')));
                    break;
                case '7days':
                    $categoryQuery->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-7 days')));
                    break;
                case '30days':
                    $categoryQuery->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-30 days')));
                    break;
            }
        }
        
        $categoryResults = $categoryQuery->select(['category', 'COUNT(*) as count'])
            ->groupBy('category')
            ->get();
            
        foreach ($categoryResults as $result) {
            $categoryStats[$result['category']] = (int)$result['count'];
        }

        return [
            'total' => $total,
            'by_level' => $levelStats,
            'by_category' => $categoryStats,
        ];
    }
}
