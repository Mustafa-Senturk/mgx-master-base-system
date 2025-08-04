<?php
namespace Core\Cli;

use Mgx\Slimdb\Connect;

class SeederHelper
{
    private static $instance = null;
    private $db;
    private $seedersPath;

    private function __construct(Connect $db, string $seedersPath)
    {
        $this->db = $db;
        $this->seedersPath = $seedersPath;
    }

    public static function getInstance(Connect $db, string $seedersPath): self
    {
        if (self::$instance === null) {
            self::$instance = new self($db, $seedersPath);
        }
        return self::$instance;
    }

    public function runSeeder(string $seederClass): void
    {
        require_once $this->seedersPath . '/' . $seederClass . '.php';
        if (class_exists($seederClass)) {
            $seeder = new $seederClass($this->db);
            $seeder->run();
            echo "Seeder çalıştırıldı: $seederClass\n";
        } else {
            echo "Seeder sınıfı bulunamadı: $seederClass\n";
        }
    }

    public function createSeederFile(string $name): void
    {
        $filename = $name . 'Seeder.php';
        $filepath = rtrim($this->seedersPath, '/') . '/' . $filename;
        $className = $name . 'Seeder';
        $newcon = <<<PHP
<?php
use Mgx\\Slimdb\\Seeder;
class {$className} extends Seeder
{
  

    public function run()
    {
    echo "Seeder çalıştırılıyor: {$className}";
      
        /***
         * Seeder içeriği buraya yazılacak
         * Örnek olarak kullanıcı verileri ekleme
        
        \$datas = [
            ['name' => 'John Doe', 'email' => 'john@example.com'],
            ['name' => 'Jane Smith', 'email' => 'jane@example.com'],
        ];
        foreach (\$datas as \$data) {
            // Veritabanına ekleme işlemi
            // Örneğin: \$this->db->queryBuilder->table('users')->insert(\$data);
            foreach (\$datas as \$data) {
                // Email kontrolü
                \$existingUser = \$this->db->queryBuilder('users')
                    ->where('email', '=', \$data['email'])
                    ->first();

                if (!\$existingUser) {
                    \$this->db->queryBuilder->table('users')->insert(\$data);
                    echo "✓ Kullanıcı eklendi: {\$data['name']} ({\$data['email']})";
                } else {
                    echo "○ Kullanıcı zaten mevcut: {\$data['name']} ({\$data['email']})";
                }
            }
        }   
    **/
        echo 'Kullanıcı seed\'i tamamlandı!';
    }
   
}
PHP;

        if (!is_dir($this->seedersPath)) {
            mkdir($this->seedersPath, 0777, true);
        }
        if (file_exists($filepath)) {
            echo "Seeder dosyası zaten mevcut: $filename\n";
            return;
        }
        file_put_contents($filepath, $newcon);
        echo "Yeni seeder dosyası oluşturuldu: $filename\n";
    }
       
       
       
    /**
     * Seeder dosyalarını listele
     */

    public function listSeeders(): array
    {
        $files = glob($this->seedersPath . '/*.php');
        $seeders = [];
        foreach ($files as $file) {
            $basename = basename($file, '.php');
            $seeders[] = $basename;
        }
        return $seeders;
    }

    public function runAllSeeders(): void
    {
        $seeders = $this->listSeeders();
        foreach ($seeders as $seederClass) {
            $this->runSeeder($seederClass);
        }
    }
}
