<?php

namespace Core\Cli;

use Core\Database\DatabaseManager;

class ModelGenHelper    
{
    private $db;
    private $queryBuilder;
    private $modelsPath;

    public function __construct(?string $modelsPath = null)
    {
        DatabaseManager::initialize();
        $this->db = DatabaseManager::getConnection();
        $this->queryBuilder = DatabaseManager::getQueryBuilder();
        $this->modelsPath = $modelsPath ?: __DIR__ . '/../../Models';
    }

    /**
     * Tüm tabloları getir
     */
    public function getTables(): array
    {
        return $this->queryBuilder->table('information_schema.tables')
            ->select(['TABLE_NAME'])
            ->where('TABLE_SCHEMA', '=', $this->db->getDatabaseName())
            ->get();
    }

    /**
     * Belirli bir tablonun sütunlarını getir
     */
    public function getTableColumns(string $tableName): array
    {
        return $this->queryBuilder->table('information_schema.columns')
            ->select(['COLUMN_NAME', 'DATA_TYPE'])
            ->where('TABLE_SCHEMA', '=', $this->db->getDatabaseName())
            ->where('TABLE_NAME', '=', $tableName)
            ->get();
    }

    /**
     * Tabloları listele ve kullanıcıdan seçim iste
     */
    public function selectTableInteractive(): ?string
    {
        $tables = $this->getTables();

        if (empty($tables)) {
            echo "Hiç tablo bulunamadı!\n";
            return null;
        }

        // Tabloları numaralandırarak listele
        echo "Veritabanındaki tablolar:\n";
        foreach ($tables as $i => $row) {
            $num = $i + 1;
            echo "  $num. {$row['TABLE_NAME']}\n";
        }

        echo "\nModel oluşturmak istediğiniz tablonun numarasını girin: ";
        $selected = trim(fgets(STDIN));

        if (!is_numeric($selected) || $selected < 1 || $selected > count($tables)) {
            echo "Geçersiz seçim!\n";
            return null;
        }

        return $tables[$selected - 1]['TABLE_NAME'];
    }

    /**
     * Belirli bir tablo için model oluştur
     */
    public function createModel(string $tableName): bool
    {
        $columns = $this->getTableColumns($tableName);

        if (empty($columns)) {
            echo "Tablo sütunları bulunamadı!\n";
            return false;
        }

        $className = $this->toCamelCase($tableName);
        $modelFile = rtrim($this->modelsPath, '/') . "/{$className}.php";

        if (file_exists($modelFile)) {
            echo "Uyarı: Model dosyası zaten mevcut: {$className}.php\n";
            return false;
        }

        $modelCode = $this->generateModelCode($className, $tableName, $columns);

        // Models dizini yoksa oluştur
        if (!is_dir($this->modelsPath)) {
            mkdir($this->modelsPath, 0777, true);
        }

        file_put_contents($modelFile, $modelCode);
        echo "Model dosyası oluşturuldu: {$className}.php\n";
        
        return true;
    }

    /**
     * Tüm tablolar için model oluştur
     */
    public function createAllModels(): array
    {
        $tables = $this->getTables();
        $results = [];

        foreach ($tables as $table) {
            $tableName = $table['TABLE_NAME'];
            echo "Model oluşturuluyor: {$tableName}\n";
            $results[$tableName] = $this->createModel($tableName);
        }

        return $results;
    }

    /**
     * Interactive mode - kullanıcı etkileşimli
     */
    public function runInteractive(): void
    {
        $tableName = $this->selectTableInteractive();
        
        if ($tableName) {
            $this->createModel($tableName);
        }
    }

    /**
     * Tablo adını CamelCase'e çevir
     */
    public function toCamelCase(string $tableName): string
    {
        return ucfirst(str_replace('_', '', ucwords($tableName, '_')));
    }

    /**
     * Fillable alanları hazırla
     */
    private function prepareFillable(array $columns): string
    {
        $fillable = array_map(function($col) { 
            return "'{$col['COLUMN_NAME']}'"; 
        }, $columns);
        
        return implode(",\n        ", $fillable);
    }

    /**
     * Sütun yorumlarını hazırla
     */
    private function prepareColumnComments(array $columns): string
    {
        $columnComments = "    /*\n";
        foreach ($columns as $col) {
            $columnComments .= "     * {$col['COLUMN_NAME']} : {$col['DATA_TYPE']}\n";
        }
        $columnComments .= "     */\n";
        
        return $columnComments;
    }

    /**
     * Ekstra metodları hazırla
     */
    private function getExtraMethods(): string
    {
        return <<<'PHP'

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
PHP;
    }

    /**
     * Model kodunu oluştur
     */
    private function generateModelCode(string $className, string $tableName, array $columns): string
    {
        $fillableStr = $this->prepareFillable($columns);
        $columnComments = $this->prepareColumnComments($columns);
        $extraMethods = $this->getExtraMethods();

        return <<<PHP
<?php

namespace Models;

use Mgx\\Slimdb\\Model;

class {$className} extends Model
{
{$columnComments}
    protected static \$table = '{$tableName}';
    
    protected static \$fillable = [
        {$fillableStr}
    ];
{$extraMethods}
}
PHP;
    }

    /**
     * Kullanım bilgilerini göster
     */
    public static function showUsage(): void
    {
        echo <<<USAGE
Model Generator Kullanımı:

// Tek model oluştur
\$generator = new ModelGenerator();
\$generator->createModel('users');

// Interactive mode
\$generator = new ModelGenerator();
\$generator->runInteractive();

// Tüm modelleri oluştur
\$generator = new ModelGenerator();
\$generator->createAllModels();

// Özel path ile
\$generator = new ModelGenerator('/custom/models/path');

USAGE;
    }
}