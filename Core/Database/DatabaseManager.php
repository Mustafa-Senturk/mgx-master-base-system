<?php
namespace Core\Database;

use Mgx\Slimdb\Connect;
use Mgx\Slimdb\QueryBuilder;
use Core\EnvLoader;

class DatabaseManager
{
    private static $connection = null;
    private static $queryBuilder = null;

    public static function initialize()
    {
        EnvLoader::load();
        if (self::$connection === null) {
            $config = [
                'host' => getenv('DB_HOST'),
                'dbname' => getenv('DB_DATABASE'),
                'username' => getenv('DB_USERNAME'),
                'password' => getenv('DB_PASSWORD'),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
            ];
            self::$connection = Connect::getInstance($config);
            self::$queryBuilder = new QueryBuilder(self::$connection);
            
            // Model sınıflarını QueryBuilder ile başlat
            self::initializeModels();
        }
    }

    private static function initializeModels()
    {
        // Model sınıflarına QueryBuilder'ı ata
        \Mgx\Slimdb\Model::setQueryBuilder(self::$queryBuilder);
    }

    public static function getConnection()
    {
        return self::$connection;
    }

    public static function getQueryBuilder()
    {
        return self::$queryBuilder;
    }
}