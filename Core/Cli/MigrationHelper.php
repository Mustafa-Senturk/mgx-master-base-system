<?php
namespace Core\Cli;

use Mgx\Slimdb\Connect;

class MigrationHelper
{
    private static $instance = null;
    private $db;
    private $migrationsPath;

    private function __construct(Connect $db, string $migrationsPath)
    {
        $this->db = $db;
        $this->migrationsPath = $migrationsPath;
    }

    public static function getInstance(Connect $db, string $migrationsPath): self
    {
        if (self::$instance === null) {
            self::$instance = new self($db, $migrationsPath);
        }
        return self::$instance;
    }

    public function resetMigrations(): void
    {
        echo "Tüm migration kayıtları siliniyor (migration tablosu sıfırlanıyor)...\n";
        $this->db->query("TRUNCATE TABLE migrations");
        echo "Migration tablosu sıfırlandı.\n";
    }

    public function createMigrationFile(string $name): void
    {
        $filename = date('Y_m_d_His') . '_' . $name . '.php';
        $filepath = rtrim($this->migrationsPath, '/') . '/' . $filename;

        $className = str_replace('_', ' ', $name);
        $className = ucwords($className);
        $className = str_replace(' ', '', $className);

        $content = <<<PHP
<?php

use Mgx\Slimdb\Migration\Migration;
use Mgx\Slimdb\TableBlueprint;

class $className extends Migration
{
    public function up()
    {
        // Migration kodunuz buraya
    }

    public function down()
    {
        // Rollback kodunuz buraya
    }
}
PHP;

        if (!is_dir($this->migrationsPath)) {
            mkdir($this->migrationsPath, 0777, true);
        }

        file_put_contents($filepath, $content);
        echo "Yeni migration dosyası oluşturuldu: $filename\n";
    }
}
