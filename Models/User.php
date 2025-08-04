<?php

namespace Models;

use Mgx\Slimdb\Model;

class User extends Model
{
    protected static $table = 'users';
    
    protected static $fillable = [
        'id',
        'username',
        'email',
        'first_name',
        'last_name',
        'avatar',
        'bio',
        'is_active',
        'is_admin',
        'is_verified',
        'website',
        'password',
        'permissions',
        'role',
        'email_verified_at'
    ];

    protected static $primaryKey = 'id';

    /**
     * Aktif kullanıcıları getir
     */
    public static function active()
    {
        return static::builder()->where('is_active', '=', 1);
    }

    /**
     * Admin kullanıcıları getir
     */
    public static function admins()
    {
        return static::builder()->where('is_admin', '=', 1);
    }

    /**
     * Doğrulanmış kullanıcıları getir
     */
    public static function verified()
    {
        return static::builder()->where('is_verified', '=', 1);
    }

    /**
     * Email ile kullanıcı bul
     */
    public static function findByEmail(string $email)
    {
        return static::builder()->where('email', '=', $email)->first();
    }

    /**
     * Username ile kullanıcı bul
     */
    public static function findByUsername(string $username)
    {
        return static::builder()->where('username', '=', $username)->first();
    }

    /**
     * Email var mı kontrol et
     */
    public static function emailExists(string $email): bool
    {
        return static::builder()->where('email', '=', $email)->count() > 0;
    }

    /**
     * Username var mı kontrol et
     */
    public static function usernameExists(string $username): bool
    {
        return static::builder()->where('username', '=', $username)->count() > 0;
    }

    /**
     * Yeni kullanıcı oluştur
     */
    public static function createUser(array $data)
    {
        $fillableData = [];
        foreach ($data as $key => $value) {
            if (in_array($key, static::$fillable)) {
                $fillableData[$key] = $value;
            }
        }
        
        // Şifre hash'le
        if (isset($fillableData['password'])) {
            $fillableData['password'] = password_hash($fillableData['password'], PASSWORD_DEFAULT);
        }
        
        // Timestamps ekle
        $fillableData['created_at'] = date('Y-m-d H:i:s');
        $fillableData['updated_at'] = date('Y-m-d H:i:s');
        
        return static::builder()->insert($fillableData);
    }

    /**
     * Şifre hash'le
     */
    public function setPasswordAttribute(string $password)
    {
        $this->setAttribute('password', password_hash($password, PASSWORD_DEFAULT));
    }

    /**
     * Şifre doğrula
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->getAttribute('password'));
    }

    /**
     * Tam adı getir
     */
    public function getFullName(): string
    {
        return trim($this->getAttribute('first_name') . ' ' . $this->getAttribute('last_name'));
    }

    /**
     * Modül izinlerini getir
     */
    public function getModulePermissions()
    {
        // permissions alanı JSON ise
        $permissions = $this->permissions ?? [];
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true);
        }
        return is_array($permissions) ? $permissions : [];
    }

    /**
     * Modeli güncelle
     */
    public function update(array $data)
    {
        foreach ($data as $key => $value) {
            $this->setAttribute($key, $value);
        }
        return $this->save();
    }

    /**
     * Varsayılan izinleri uygula
     */
    public function applyDefaultPermissions()
    {
        $defaultPermissions = [
            'dashboard' => ['read' => true],
            'profile' => ['read' => true, 'update' => true]
        ];
        
        $this->setModulePermissions($defaultPermissions);
    }

    /**
     * Modül izinlerini ayarla
     */
    public function setModulePermissions($permissions)
    {
        // permissions alanı JSON olarak kaydedilecek
        $this->permissions = json_encode($permissions);
        $this->save();
    }

    /**
     * Mevcut izinleri getir
     */
    public static function getAvailablePermissions()
    {
        // Sabit izin türleri
        return ['create', 'read', 'update', 'delete'];
    }
}
