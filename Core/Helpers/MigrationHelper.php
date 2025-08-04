<?php
namespace Core\Helpers;

use Mgx\Slimdb\MigrationRunner;
use Mgx\Slimdb\Connect;

class MigrationHelper
{
    private static $instance = null;
    private $runner;
    private $migrationsPath;
    private $db;

    private function __construct(Connect $db, string $migrationsPath)
    {
        $this->runner = new MigrationRunner($db, $migrationsPath);
        $this->migrationsPath = $migrationsPath;
        $this->db = $db;
    }

    public static function getInstance(Connect $db, string $migrationsPath): self
    {
        if (self::$instance === null) {
            self::$instance = new self($db, $migrationsPath);
        }
        return self::$instance;
    }

    public function migrate()
    {
        $this->runner->migrate();
    }

    public function rollback($steps = 1)
    {
        $this->runner->rollback($steps);
    }

    public function status()
    {
        $this->runner->status();
    }

    public function getRunner()
    {
        return $this->runner;
    }

    public function createMigrationFile(string $name): void
    {
        $filename = date('Y_m_d_His') . '_' . $name . '.php';
        $filepath = rtrim($this->migrationsPath, '/') . '/' . $filename;

        $className = str_replace('_', ' ', $name);
        $className = ucwords($className);
        $className = str_replace(' ', '', $className);

        $content = "<?php\n\nuse Mgx\\Slimdb\\Migration\\Migration;\nuse Mgx\\Slimdb\\TableBlueprint;\n\nclass $className extends Migration\n{\n    public function up()\n    {\n        // Migration kodunuz buraya\n    }\n\n    public function down()\n    {\n        // Rollback kodunuz buraya\n    }\n}\n";

        if (!is_dir($this->migrationsPath)) {
            mkdir($this->migrationsPath, 0777, true);
        }
        file_put_contents($filepath, $content);
        echo "Yeni migration dosyası oluşturuldu: $filename\n";
    }

    public function resetMigrations(): void
    {
        echo "Tüm migration kayıtları siliniyor (migration tablosu sıfırlanıyor)...\n";
        $this->db->query("TRUNCATE TABLE migrations");
        echo "Migration tablosu sıfırlandı.\n";
    }
}
