# MGX Master Base System

**MGX Master Base System**, modern PHP projeler için geliştirilmiş kapsamlı bir CLI araç setidir. Migration, model üretimi, seeder yönetimi ve veritabanı işlemleri için güçlü komut satırı araçları sunar.

![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue)
![License](https://img.shields.io/badge/License-MIT-green)
![Version](https://img.shields.io/badge/Version-3.0-orange)

## 🚀 Özellikler

### 📊 Migration Yönetimi
- **Otomatik Migration Oluşturma**: Zamansal damgalı migration dosyaları
- **İleri/Geri Migration**: Veritabanı versiyonlarını yönetme
- **Migration Durumu**: Hangi migration'ların çalıştırıldığını görme
- **Migration Sıfırlama**: Tüm migration geçmişini temizleme

### 🌱 Seeder Sistemi  
- **Otomatik Seeder Oluşturma**: Template tabanlı seeder dosya üretimi
- **Toplu Seeder Çalıştırma**: Tüm seeder'ları tek komutla çalıştırma
- **Seeder Listeleme**: Mevcut seeder dosyalarını görüntüleme
- **Özelleştirilebilir Şablonlar**: Esnek seeder yapıları

### 🏗️ Model Generator
- **Otomatik Model Oluşturma**: Veritabanı tablolarından model sınıfları üretme
- **İnteraktif Seçim**: Tablolar arası kolay gezinme
- **Akıllı CamelCase Dönüşümü**: Tablo adlarından sınıf adları üretme
- **Fillable Alanlar**: Otomatik fillable array oluşturma
- **Gelişmiş Metodlar**: findAll, findById, paginate gibi hazır metodlar

### 🔄 Model + Seeder Entegrasyonu
- **Birleşik Üretim**: Model ve seeder'ı aynı anda oluşturma
- **Toplu İşlem**: Tüm tablolar için model+seeder üretimi
- **İnteraktif Mod**: Çoklu tablo seçimi ile esnek işlemler

### 🗄️ Veritabanı Yönetimi
- **Bağlantı Durumu**: Veritabanı sağlık kontrolü
- **Tablo Analizi**: Detaylı tablo yapısı görüntüleme
- **Boyut Analizi**: Tablo bazında disk kullanımı
- **Yedekleme Rehberi**: Veritabanı yedekleme komutları

## 📋 Sistem Gereksinimleri

- **PHP**: 7.4 veya üzeri
- **Composer**: Dependency yönetimi için
- **MySQL/MariaDB**: Veritabanı sistemi
- **Terminal/Command Line**: Komut satırı erişimi

## 🛠️ Kurulum

### 1. Proje İndirme
```bash
git clone https://github.com/yourusername/mgx-master-base-system.git
cd mgx-master-base-system
```

### 2. Bağımlılıkları Yükleme
```bash
composer install
```

### 3. Veritabanı Yapılandırması
`.env` dosyasında veritabanı ayarlarınızı yapılandırın:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=your_database
DB_USER=your_username
DB_PASS=your_password
```

### 4. Mxcli'yi Çalıştırılabilir Yapma
```bash
chmod +x Mxcli
```

## 📚 Komut Kılavuzu

### Migration Komutları

#### Yeni Migration Oluşturma
```bash
php Mxcli new create_users_table
php Mxcli new add_email_to_users
```

#### Migration'ları Çalıştırma
```bash
# Tüm bekleyen migration'ları çalıştır
php Mxcli migrate

# Migration durumunu görüntüle
php Mxcli status
```

#### Migration Geri Alma
```bash
# Son migration'ı geri al
php Mxcli rollback

# Son 3 migration'ı geri al
php Mxcli rollback 3
```

#### Migration Sıfırlama
```bash
# Tüm migration geçmişini temizle
php Mxcli reset
```

### Seeder Komutları

#### Seeder Oluşturma
```bash
# Yeni seeder dosyası oluştur
php Mxcli seed:create UserSeeder
php Mxcli seed:new PostSeeder
```

#### Seeder Çalıştırma
```bash
# Belirli bir seeder'ı çalıştır
php Mxcli seed UserSeeder

# Tüm seeder'ları çalıştır
php Mxcli seed:all
```

#### Seeder Listeleme
```bash
# Mevcut seeder dosyalarını listele
php Mxcli seed:list
```

### Model Generator Komutları

#### Tek Model Oluşturma
```bash
# Belirli bir tablo için model oluştur
php Mxcli modelgen:table users
php Mxcli modelgen:table blog_posts
```

#### İnteraktif Model Oluşturma
```bash
# Tablolar arası seçim yaparak model oluştur
php Mxcli modelgen:interactive
```

#### Toplu Model Oluşturma
```bash
# Tüm tablolar için model oluştur
php Mxcli modelgen:all

# Özel dizine model oluştur
php Mxcli modelgen:path /custom/path users
```

### Model + Seeder Komutları

#### Birleşik Oluşturma
```bash
# Tablo için hem model hem seeder oluştur
php Mxcli modelgen:seeder users
php Mxcli modelgen:seeder blog_posts
```

#### Toplu Model + Seeder
```bash
# Tüm tablolar için model + seeder oluştur
php Mxcli modelgen:seeder:all
```

#### İnteraktif Model + Seeder
```bash
# Çoklu seçim ile model + seeder oluştur
php Mxcli modelgen:seeder:interactive
```
**İnteraktif kullanım örnekleri:**
- Tek tablo: `3`
- Birden fazla tablo: `1,3,5,8`
- Tüm tablolar: `all`
- Çıkış: `q`

### Veritabanı Yönetimi Komutları

#### Veritabanı Durumu
```bash
# Bağlantı durumu ve genel bilgiler
php Mxcli db:status
```

#### Tablo Listeleme
```bash
# Tüm tabloları ve kayıt sayılarını görüntüle
php Mxcli db:tables
```

#### Tablo Detayları
```bash
# Belirli bir tablonun detaylı bilgilerini görüntüle
php Mxcli db:table users
php Mxcli db:table blog_posts
```

#### Boyut Analizi
```bash
# Veritabanı boyut analizi (tablo bazında)
php Mxcli db:size
```

#### Yedekleme Rehberi
```bash
# Yedekleme komutlarını görüntüle
php Mxcli db:backup
php Mxcli db:backup custom_backup_name.sql
```

### Yardım Komutları

```bash
# Genel yardım
php Mxcli help

# Model generator yardımı
php Mxcli modelgen:help
```

## 🏗️ Proje Yapısı

```
MasterBaseSystem/
├── Mxcli                     # Ana CLI dosyası
├── Core/                     # Çekirdek sistem dosyaları
│   ├── Cli/                  # CLI yardımcı sınıfları
│   │   ├── MigrationHelper.php
│   │   ├── SeederHelper.php
│   │   └── ModelGenHelper.php
│   ├── Database/             # Veritabanı yönetimi
│   │   └── DatabaseManager.php
│   └── Helpers/              # Yardımcı sınıflar
├── Migrations/               # Migration dosyaları
├── Seeders/                  # Seeder dosyaları
├── Models/                   # Model sınıfları
├── Controllers/              # Controller sınıfları
├── Templates/                # Twig şablonları
├── Router/                   # Route tanımları
└── vendor/                   # Composer bağımlılıkları
```

## 🔧 Gelişmiş Örnekler

### Migration Örneği
```php
<?php
use Mgx\Slimdb\Migration\Migration;
use Mgx\Slimdb\TableBlueprint;

class CreateUsersTable extends Migration
{
    public function up()
    {
        $this->create('users', function (TableBlueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->timestamps();
        });
    }

    public function down()
    {
        $this->drop('users');
    }
}
```

### Otomatik Oluşturulan Model Örneği
```php
<?php
namespace Models;

use Mgx\Slimdb\Model;

class Users extends Model
{
    /*
     * id : bigint
     * name : varchar
     * email : varchar
     * email_verified_at : timestamp
     * password : varchar
     * created_at : timestamp
     * updated_at : timestamp
     */
    
    protected static $table = 'users';
    
    protected static $fillable = [
        'name',
        'email',
        'email_verified_at',
        'password'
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
     * Sayfalama ile kayıt getir
     */
    public static function paginate(int $page = 1, int $perPage = 15)
    {
        $offset = ($page - 1) * $perPage;
        return static::builder()->limit($perPage)->offset($offset)->get();
    }
}
```

### Seeder Örneği
```php
<?php
use Mgx\Slimdb\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        echo "Seeder çalıştırılıyor: UserSeeder";
        
        $datas = [
            [
                'name' => 'John Doe', 
                'email' => 'john@example.com',
                'password' => password_hash('secret', PASSWORD_DEFAULT)
            ],
            [
                'name' => 'Jane Smith', 
                'email' => 'jane@example.com',
                'password' => password_hash('secret', PASSWORD_DEFAULT)
            ],
        ];
        
        foreach ($datas as $data) {
            $this->db->table('users')->insert($data);
        }
    }
}
```

## 🔍 İpuçları ve En İyi Uygulamalar

### Migration İpuçları
- **Anlamlı İsimler**: Migration dosyalarına açıklayıcı isimler verin
- **Küçük Değişiklikler**: Büyük değişiklikleri küçük migration'lara bölün
- **Rollback Planı**: Her migration için down() metodunu mutlaka yazın

### Model İpuçları
- **Fillable Kontrolü**: Güvenlik için fillable alanları kontrol edin
- **İlişki Tanımları**: Model ilişkilerini doğru şekilde tanımlayın
- **Validation**: Model seviyesinde validation kuralları ekleyin

### Seeder İpuçları
- **Test Verileri**: Gerçekçi test verileri kullanın
- **Çevre Farkındalığı**: Production ortamında dikkatli olun
- **Bağımlılık Sırası**: Seeder'ları doğru sırada çalıştırın

## ⚠️ Güvenlik Notları

- **Production Ortamı**: Production'da seeder'ları dikkatle kullanın
- **Yedekleme**: Önemli verileri migration öncesi yedekleyin
- **Erişim Kontrolü**: CLI aracına erişimi sınırlayın
- **Parola Güvenliği**: Veritabanı kimlik bilgilerini güvenli tutun

## 🐛 Sorun Giderme

### Yaygın Hatalar

#### "Table doesn't exist" Hatası
```bash
# Migration'ları çalıştırmayı unutmuş olabilirsiniz
php Mxcli migrate
```

#### "Model file already exists" Uyarısı
```bash
# Normal bir uyarıdır, model zaten mevcut
# Mevcut modeli silip yeniden oluşturabilirsiniz
```

#### Database Connection Error
```bash
# .env dosyasındaki veritabanı ayarlarını kontrol edin
php Mxcli db:status
```

### Debug Modları
```bash
# Verbose çıktı için -v bayrağı kullanın
php Mxcli migrate -v

# Dry-run için --dry-run kullanın
php Mxcli migrate --dry-run
```

## 🔄 Güncellemeler ve Versiyonlama

### Sistem Güncelleme
```bash
git pull origin main
composer update
```

### Version Kontrolü
- **v3.0**: İnteraktif model+seeder generator
- **v2.5**: Veritabanı yönetim komutları
- **v2.0**: Model generator sistemi
- **v1.0**: Temel migration ve seeder sistemi

## 🤝 Katkıda Bulunma

1. **Fork** edin
2. **Feature branch** oluşturun (`git checkout -b feature/AmazingFeature`)
3. **Commit** yapın (`git commit -m 'Add some AmazingFeature'`)
4. **Push** edin (`git push origin feature/AmazingFeature`)
5. **Pull Request** açın

## 📝 Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Detaylar için [LICENSE](LICENSE) dosyasına bakın.

## 👥 Katkıda Bulunanlar

- **Microman** - *İlk geliştirici* - [@microman](https://github.com/microman)

## 📞 İletişim

- **E-posta**: support@mgx.dev
- **GitHub**: https://github.com/mgx/master-base-system
- **Dokümantasyon**: https://docs.mgx.dev

## 🙏 Teşekkürler

- [Twig](https://twig.symfony.com/) - Template engine
- [MGX SlimDB](https://github.com/mgx/slimdb) - Database ORM
- [MGX Router](https://github.com/mgx/router) - Routing system

---

**MGX Master Base System** ile geliştirme sürecinizi hızlandırın! 🚀
