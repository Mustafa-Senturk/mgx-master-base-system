<?php

namespace Models;

use Mgx\Slimdb\Model;

class Users extends Model
{
    /*
     * id : bigint
     * username : varchar
     * email : varchar
     * first_name : varchar
     * last_name : varchar
     * avatar : varchar
     * bio : varchar
     * role : varchar
     * is_active : tinyint
     * is_admin : tinyint
     * is_verified : tinyint
     * website : varchar
     * password : varchar
     * email_verified_at : timestamp
     * created_at : timestamp
     * updated_at : timestamp
     */

    protected static $table = 'users';
    
    protected static $fillable = [
        'id',
        'username',
        'email',
        'first_name',
        'last_name',
        'avatar',
        'bio',
        'role',
        'is_active',
        'is_admin',
        'is_verified',
        'website',
        'password',
        'email_verified_at',
        'created_at',
        'updated_at'
    ];

    /**
     * Tüm kayıtları getir
     */
    public static function findAll()
    {
        return static::builder()->get();
    }

    /**
     * ID ile kayıt getir
     */
    public static function findById(int $id)
    {
        return static::builder()->where('id', '=', $id)->first();
    }

    /**
     * Son kaydı getir
     */
    public static function lastRecord()
    {
        return static::builder()->orderBy('id', 'DESC')->first();
    }

    /**
     * Limitli kayıt getir
     */
    public static function limitRecords(int $limit = 10)
    {
        return static::builder()->orderBy('id', 'DESC')->limit($limit)->get();
    }

    /**
     * Sıralı kayıt getir
     */
    public static function orderBy(string $column, string $direction = 'ASC')
    {
        return static::builder()->orderBy($column, $direction);
    }

    /**
     * Sayfalama ile kayıt getir
     */
    public static function paginate(int $page = 1, int $perPage = 15)
    {
        $offset = ($page - 1) * $perPage;
        return static::builder()->limit($perPage)->offset($offset)->get();
    }

    /**
     * Aktif kayıtları getir (status sütunu varsa)
     */
    public static function active()
    {
        return static::builder()->where('status', '=', 1);
    }
}