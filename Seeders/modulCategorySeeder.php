<?php
use Mgx\Slimdb\Connect;
use Mgx\Slimdb\Seeder;

class modulCategorySeeder extends Seeder
{
    public function run():void
    {
    echo "Seeder çalıştırılıyor: modulCategorySeeder";

        $datas[] = array(
            'name' => 'content',
            'display_name' => 'İçerik Yönetimi',
            'description' => 'İçerik yönetimi modülleri',
            'icon' => 'fas fa-file-alt',
            'color' => '#28a745',
            'sort_order' => 1,
        );
        $datas[] = array(
            'name' => 'ecommerce',
            'display_name' => 'E-Ticaret',
            'description' => 'E-Ticaret modülleri',
            'icon' => 'fas fa-shopping-cart',
            'color' => '#ffc107',
            'sort_order' => 2,
        );
        $datas[] = array(
            'name' => 'social',
            'display_name' => 'Sosyal Medya',
            'description' => 'Sosyal medya entegrasyonları',
            'icon' => 'fas fa-share-alt',
            'color' => '#007bff',
            'sort_order' => 3,
        );
        $datas[] = array(
            'name' => 'seo',
            'display_name' => 'SEO & Analytics',
            'description' => 'Arama motoru optimizasyonu ve analiz modülleri',
            'icon' => 'fas fa-chart-line',
            'color' => '#6f42c1',
            'sort_order' => 4,
        );
        $datas[] = array(
            'name' => 'security',
            'display_name' => 'Güvenlik',
            'description' => 'Güvenlik ve koruma modülleri',
            'icon' => 'fas fa-shield-alt',
            'color' => '#dc3545',
            'sort_order' => 5,
        );
        $datas[] = array(
            'name' => 'utility',
            'display_name' => 'Yardımcı Araçlar',
            'description' => 'Genel yardımcı modüller',
            'icon' => 'fas fa-tools',
            'color' => '#6c757d',
            'sort_order' => 6,
        );
        $datas[] = array(
            'name' => 'api',
            'display_name' => 'API & Entegrasyon',
            'description' => 'API ve üçüncü parti entegrasyonlar',
            'icon' => 'fas fa-plug',
            'color' => '#17a2b8',
            'sort_order' => 7,
        );
        $datas[] = array(
            'name' => 'admin',
            'display_name' => 'Yönetim Paneli',
            'description' => 'Admin panel geliştirmeleri',
            'icon' => 'fas fa-cogs',
            'color' => '#fd7e14',
            'sort_order' => 8,
        );
        $datas[] = array(
            'name' => 'other',
            'display_name' => 'Diğer',
            'description' => 'Kategorize edilmemiş modüller',  
            'icon' => 'fas fa-cube',
            'color' => '#868e96',
            'sort_order' => 9,
        );

        $datas[] = array(
            'name' => 'marketing',
            'display_name' => 'Pazarlama',
            'description' => 'Pazarlama ve kampanya modülleri',
            'icon' => 'fas fa-bullhorn',
            'color' => '#fd7e14',
            'sort_order' => 10,
        );

        $datas[] = array(
            'name' => 'Product',
            'display_name' => 'Ürün Yönetimi',
            'description' => 'Ürün ekleme, güncelleme ve silme modülleri',
            'icon' => 'fas fa-box"',
            'color' => '#e4e400ff',
            'sort_order' => 11,
        );
        $datas[] = array(
            'name' => 'subscriptions',
            'display_name' => 'Abonelik Yönetimi',
            'description' => 'Abonelik takibi ve yönetimi modülleri',
            'icon' => 'fas fa-receipt',
            'color' => '#ff5733',
            'sort_order' => 12,
        );
        $datas[] = array(
            'name' => 'server',
            'display_name' => 'Sunucu Yönetimi',
            'description' => 'Sunucu yapılandırması ve yönetimi modülleri',
            'icon' => 'fas fa-server',
            'color' => '#007bff',
            'sort_order' => 13,
        );

        $datas[] = array(
            'name' => 'vps',
            'display_name' => 'VPS Yönetimi',
            'description' => 'Sanal özel sunucu yönetimi modülleri',
            'icon' => 'fas fa-server',
            'color' => '#007bff',
            'sort_order' => 15,
        );


            // Veritabanına ekleme işlemi
            foreach ($datas as $data) {
               $existingCategory = $this->queryBuilder->table('module_categories')
                ->where('name', '=', $data['name'])
                ->first();
                if (!$existingCategory) {
                    $this->queryBuilder->table('module_categories')->insert($data);
                    echo "✓ Modül eklendi: {$data['name']}\n";
                } else {
                    echo "○ Modül zaten mevcut: {$data['name']}\n";
                }

            }
        echo 'Modül seed\'i tamamlandı!';
    }
   
}