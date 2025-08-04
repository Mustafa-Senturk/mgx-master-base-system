<?php

namespace Controllers;

use Core\Modules\ModuleManager;
use Core\Helpers\RouteHelper;

class ModuleController extends BaseController
{


    // ==================== MODÜL YÖNETİMİ ====================

    /**
     * Modül listesi
     */
    
    public function modules($request)
    {
        $category = $request->param('category');
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? 'all';

        $query = $this->qb->table('modules');

        // Kategori filtresi
        if ($category && $category !== 'all') {
            $query->where('modules.category', '=', $category);
        }

        // Arama filtresi
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('modules.display_name', 'LIKE', "%{$search}%")
                  ->orWhere('modules.description', 'LIKE', "%{$search}%")
                  ->orWhere('modules.name', 'LIKE', "%{$search}%");
            });
        }

        // Durum filtresi
        switch ($status) {
            case 'active':
                $query->where('modules.enabled', '=', true)->where('modules.installed', '=', true);
                break;
            case 'inactive':
                $query->where('modules.enabled', '=', false)->where('modules.installed', '=', true);
                break;
            case 'installed':
                $query->where('modules.installed', '=', true);
                break;
            case 'not-installed':
                $query->where('modules.installed', '=', false);
                break;
        }

        $results = $query->orderBy('modules.priority', 'desc')
                        ->orderBy('modules.name')
                        ->get();

        // Sonuçları modül bazında grupla
        $modules = [];
        foreach ($results as $row) {
            $modName = $row['name'];
            if (!isset($modules[$modName])) {
                $modules[$modName] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    
                    'display_name' => $row['display_name'],
                    'description' => $row['description'],
                    'category' => $row['category'],
                    'icon' => $row['icon'],
                    'show_in_sidebar' => $row['show_in_sidebar'],
                    'sidebar_order' => $row['sidebar_order'],
                    'menu_title' => $row['menu_title'],
                    'menu_url' => $row['menu_url'],
                    'version' => $row['version'],
                    'author' => $row['author'],
                    'enabled' => $row['enabled'],
                    'installed' => $row['installed'],
                    'priority' => $row['priority'],
                    'load_order' => $row['load_order'],
                    'settings' => [],
                    'permissions' => [],
                    'categoryModel' => null
                ];
            }
            // Ayar ekle
            if (!empty($row['module_settings.id'])) {
                $modules[$modName]['settings'][] = [
                    'id' => $row['module_settings.id'],
                    'module_name' => $row['module_settings.module_name'],
                    'setting_key' => $row['module_settings.setting_key'],
                    'setting_value' => $row['module_settings.setting_value'],
                    'setting_type' => $row['module_settings.setting_type'],
                    'is_public' => $row['module_settings.is_public']
                ];
            }
            // İzin ekle
            if (!empty($row['module_permissions.id'])) {
                $modules[$modName]['permissions'][] = [
                    'id' => $row['module_permissions.id'],
                    'module_name' => $row['module_permissions.module_name'],
                    'permission_name' => $row['module_permissions.permission_name'],
                    'permission_description' => $row['module_permissions.permission_description']
                ];
            }
            // Kategori ekle
            if (!empty($row['module_categories.name'])) {
                $modules[$modName]['categoryModel'] = [
                    'name' => $row['module_categories.name'],
                    'display_name' => $row['module_categories.display_name'],
                    'description' => $row['module_categories.description'],
                    'icon' => $row['module_categories.icon'],
                    'color' => $row['module_categories.color'],
                    'sort_order' => $row['module_categories.sort_order']
                ];
            }
        }
        // Dizi indexlerini sıfırdan başlat
        $modules = array_values($modules);

        $moduleManager = ModuleManager::getInstance();
        $fileSystemModules = $moduleManager->getAllModules();
        
        $categories = $this->qb->table('module_categories')
            ->orderBy('sort_order')
            ->orderBy('display_name')
            ->get();
        
        // İstatistikler
        $stats = [
            'total' => $this->qb->table('modules')->count(),
            'active' => $this->qb->table('modules')->where('enabled', '=', true)->where('installed', '=', true)->count(),
            'inactive' => $this->qb->table('modules')->where('enabled', '=', false)->where('installed', '=', true)->count(),
            'not_installed' => $this->qb->table('modules')->where('installed', '=', false)->count()
        ];

        return $this->render('admin/modules/index.twig', [
            'title' => 'Modül Yönetimi',
            'modules' => $modules,
            'filesystem_modules' => $fileSystemModules,
            'categories' => $categories,
            'current_category' => $category,
            'search' => $search,
            'status' => $status,
            'stats' => $stats
        ]);
    }

    /**
     * Modül detayları
     */
    public function moduleShow($request)
    {
        $name = $request->param('name');
        
        try {
            // Modül bilgisini çek
            $module = $this->qb->table('modules')
                ->where('name', '=', $name)
                ->first();
                
            if (!$module) {
                throw new \Exception('Modül bulunamadı');
            }
            
            // Modül ayarlarını çek
            $settings = $this->qb->table('module_settings')
                ->where('module_name', '=', $name)
                ->get();
            
            // Modül izinlerini çek
            $permissions = $this->qb->table('module_permissions')
                ->where('module_name', '=', $name)
                ->get();
            
            // Modül bağımlılıklarını çek
            $dependencies = $this->qb->table('module_dependencies')
                ->where('module_name', '=', $name)
                ->get();
            
            // Verileri birleştir
            $module['settings'] = $settings;
            $module['permissions'] = $permissions;
            $module['dependencies'] = $dependencies;

            $moduleManager = ModuleManager::getInstance();
            $fileInfo = $moduleManager->getModuleInfo($name);

            return $this->render('admin/modules/show.twig', [
                'title' => $module['display_name'] . ' - Modül Detayı',
                'module' => $module,
                'file_info' => $fileInfo
            ]);
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Modül bulunamadı: ' . $e->getMessage());
            return $this->redirect("{$this->admin_prefix}/modules");
        }
    }

    /**
     * Modül aktif/pasif etme
     */
    public function moduleToggle($request)
    {
        $name = $request->param('name');
        
        try {
            $module = $this->qb->table('modules')
                ->where('name', '=', $name)
                ->first();
                
            if (!$module) {
                throw new \Exception('Modül bulunamadı');
            }
            
            if (!$module['installed'] && $_POST['action'] === 'enable') {
                throw new \Exception('Modül önce kurulmalıdır!');
            }
            
            $action = $_POST['action'] ?? 'toggle';
            
            switch ($action) {
                case 'enable':
                    // Bağımlılık kontrolü
                    $dependencies = $this->qb->table('module_dependencies')
                        ->where('module_name', '=', $name)
                        ->where('is_required', '=', true)
                        ->get();
                    
                    foreach ($dependencies as $dep) {
                        $depModule = $this->qb->table('modules')
                            ->where('name', '=', $dep['depends_on'])
                            ->where('enabled', '=', true)
                            ->where('installed', '=', true)
                            ->first();
                        
                        if (!$depModule) {
                            throw new \Exception("Bağımlılık karşılanmıyor: {$dep['depends_on']}");
                        }
                    }
                    
                    $this->qb->table('modules')
                        ->where('name', '=', $name)
                        ->update(['enabled' => 1]);
                    
                    $message = $module['display_name'] . ' modülü etkinleştirildi.';
                    break;
                    
                case 'disable':
                    $this->qb->table('modules')
                        ->where('name', '=', $name)
                        ->update(['enabled' => 0]);
                    
                    $message = $module['display_name'] . ' modülü devre dışı bırakıldı.';
                    break;
                    
                default:
                    $newStatus = $module['enabled'] ? 0 : 1;
                    $this->qb->table('modules')
                        ->where('name', '=', $name)
                        ->update(['enabled' => $newStatus]);
                    
                    $message = $module['display_name'] . ' modülü ' . ($newStatus ? 'etkinleştirildi' : 'devre dışı bırakıldı') . '.';
            }
            
            $this->addFlashMessage('success', $message);
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'İşlem başarısız: ' . $e->getMessage());
        }
        
        return $this->redirect("{$this->admin_prefix}/modules");
    }

    /**
     * Modül kurma/kaldırma
     */
    public function moduleInstall($request)
    {
        $name = $request->param('name');
        
        try {
            $moduleManager = ModuleManager::getInstance();
            $action = $_POST['action'] ?? 'install';
            
            if ($action === 'install') {
                // Dosya sisteminden modülü kontrol et
                if (!$moduleManager->moduleExists($name)) {
                    throw new \Exception('Modül dosya sisteminde bulunamadı!');
                }
                
                // Mevcut modülü kontrol et
                $existingModule = $this->qb->table('modules')
                    ->where('name', '=', $name)
                    ->first();
                
                // Dosyadan bilgileri yükle
                $fileInfo = $moduleManager->getModuleInfo($name);
                
                $moduleData = [
                    'name' => $name,
                    'display_name' => $fileInfo['display_name'] ?? ucfirst($name),
                    'description' => $fileInfo['description'] ?? ucfirst($name) . ' modülü',
                    'version' => $fileInfo['version'] ?? '1.0.0',
                    'author' => $fileInfo['author'] ?? 'MgxR1',
                    'category' => $fileInfo['category'] ?? 'other',
                    'icon' => $fileInfo['icon'] ?? 'fas fa-cube',
                    'show_in_sidebar' => $fileInfo['show_in_sidebar'] ?? 0,
                    'sidebar_order' => $fileInfo['sidebar_order'] ?? 999,
                    'menu_title' => $fileInfo['menu_title'] ?? null,
                    'menu_url' => $fileInfo['menu_url'] ?? null,
                    'namespace' => 'Modules\\' . $name,
                    'path' => '/Modules/' . $name,
                    'config' => json_encode($fileInfo['config'] ?? []),
                    'permissions' => json_encode($fileInfo['permissions'] ?? []),
                    'tags' => json_encode($fileInfo['tags'] ?? []),
                    'min_php_version' => $fileInfo['min_php_version'] ?? '7.4',
                    'max_php_version' => $fileInfo['max_php_version'] ?? null,
                    'license' => $fileInfo['license'] ?? 'MIT',
                    'homepage' => $fileInfo['homepage'] ?? null,
                    'repository' => $fileInfo['repository'] ?? null,
                    'priority' => $fileInfo['priority'] ?? 0,
                    'load_order' => $fileInfo['load_order'] ?? 100,
                    'installed' => 1,
                    'install_date' => date('Y-m-d H:i:s')
                ];
                
                if ($existingModule) {
                    // Güncelle
                    $this->qb->table('modules')
                        ->where('name', '=', $name)
                        ->update($moduleData);
                } else {
                    // Yeni ekle
                    $this->qb->table('modules')->insert($moduleData);
                }
                
                $this->addFlashMessage('success', $name . ' modülü başarıyla kuruldu.');
                
            } else if ($action === 'uninstall') {
                $module = $this->qb->table('modules')
                    ->where('name', '=', $name)
                    ->first();
                    
                if (!$module) {
                    throw new \Exception('Modül bulunamadı');
                }
                
                // Önce devre dışı bırak
                $this->qb->table('modules')
                    ->where('name', '=', $name)
                    ->update([
                        'enabled' => 0,
                        'installed' => 0
                    ]);
                
                $this->addFlashMessage('success', $module['display_name'] . ' modülü kaldırıldı.');
            }
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'İşlem başarısız: ' . $e->getMessage());
        }

        return $this->redirect($this->admin_prefix . '/modules');
    }

    /**
     * Modül ayarları
     */
    public function moduleSettings($request)
    {
        $name = $request->param('name');
        
        try {
            $module = $this->qb->table('modules')
                ->where('name', '=', $name)
                ->first();
                
            if (!$module) {
                throw new \Exception('Modül bulunamadı');
            }
            
            // Modül ayarlarını çek
            $settings = $this->qb->table('module_settings')
                ->where('module_name', '=', $name)
                ->get();
            
            $module['settings'] = $settings;
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    // Yeni ayar ekleme kontrolü
                    if (!empty($_POST['new_setting_key'])) {
                        $newKey = trim($_POST['new_setting_key']);
                        $newValue = $_POST['new_setting_value'] ?? '';
                        $newType = $_POST['new_setting_type'] ?? 'string';
                        $newIsPublic = isset($_POST['new_setting_public']) ? 1 : 0;
                        
                        // Aynı anahtar var mı kontrol et
                        $existingSetting = $this->qb->table('module_settings')
                            ->where('module_name', '=', $name)
                            ->where('setting_key', '=', $newKey)
                            ->first();
                            
                        if ($existingSetting) {
                            $this->addFlashMessage('error', "'{$newKey}' anahtarı zaten mevcut!");
                            return $this->redirect("{$this->admin_prefix}/modules/{$name}/settings");
                        }
                        
                        // Yeni ayarı ekle
                        $this->qb->table('module_settings')->insert([
                            'module_name' => $name,
                            'setting_key' => $newKey,
                            'setting_value' => $newValue,
                            'setting_type' => $newType,
                            'is_public' => $newIsPublic,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                        
                        $this->addFlashMessage('success', "'{$newKey}' ayarı başarıyla eklendi.");
                        return $this->redirect("{$this->admin_prefix}/modules/{$name}/settings");
                    }
                    
                    // Mevcut ayarları güncelle
                    $settings = $_POST['settings'] ?? [];
                    $updatedCount = 0;
                    
                    foreach ($settings as $key => $value) {
                        $type = $_POST['setting_types'][$key] ?? 'string';
                        $isPublic = isset($_POST['setting_public'][$key]) ? 1 : 0;
                        
                        $this->qb->table('module_settings')
                            ->where('module_name', '=', $name)
                            ->where('setting_key', '=', $key)
                            ->update([
                                'setting_value' => $value,
                                'setting_type' => $type,
                                'is_public' => $isPublic,
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        
                        $updatedCount++;
                    }
                    
                    if ($updatedCount > 0) {
                        $this->addFlashMessage('success', "{$updatedCount} ayar başarıyla güncellendi.");
                    } else {
                        $this->addFlashMessage('info', 'Güncellenecek ayar bulunamadı.');
                    }
                    
                    return $this->redirect("{$this->admin_prefix}/modules/{$name}/settings");
                    
                } catch (\Throwable $th) {
                    $this->addFlashMessage('error', 'Hata: ' . $th->getMessage());
                    return $this->redirect("{$this->admin_prefix}/modules/{$name}/settings");
                }
            }
            
            return $this->render('admin/modules/settings.twig', [
                'title' => $module['display_name'] . ' - Ayarlar',
                'module' => $module
            ]);
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Modül bulunamadı: ' . $e->getMessage());
            return $this->redirect("{$this->admin_prefix}/modules");
        }
    }

    /**
     * Modül keşfetme (dosya sisteminden)
     */
    public function moduleDiscover($request)
    {
        try {
            $moduleManager = ModuleManager::getInstance();
            $discovered = $moduleManager->getAllModules();
            $synced = 0;
            
            foreach ($discovered as $name => $info) {
                $existingModule = $this->qb->table('modules')
                    ->where('name', '=', $name)
                    ->first();
                
                if (!$existingModule) {
                    $this->qb->table('modules')->insert([
                        'name' => $name,
                        'display_name' => $info['display_name'] ?? ucfirst($name),
                        'description' => $info['description'] ?? ucfirst($name) . ' modülü',
                        'version' => $info['version'] ?? '1.0.0',
                        'author' => $info['author'] ?? 'MgxR1',
                        'category' => $info['category'] ?? 'other',
                        'icon' => $info['icon'] ?? 'fas fa-cube',
                        'show_in_sidebar' => $info['show_in_sidebar'] ?? 0,
                        'sidebar_order' => $info['sidebar_order'] ?? 999,
                        'menu_title' => $info['menu_title'] ?? null,
                        'menu_url' => $info['menu_url'] ?? null,
                        'namespace' => 'Modules\\' . $name,
                        'path' => '/Modules/' . $name,
                        'enabled' => $info['enabled'] ?? 0,
                        'installed' => 0,
                        'auto_discovery' => 1,
                        'tags' => json_encode($info['tags'] ?? []),
                        'min_php_version' => $info['min_php_version'] ?? '7.4',
                        'license' => $info['license'] ?? 'MIT',
                        'priority' => $info['priority'] ?? 0,
                        'load_order' => $info['load_order'] ?? 100,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                    
                    $synced++;
                }
            }
            
            $this->addFlashMessage('success', "$synced yeni modül keşfedildi ve veritabanına eklendi.");
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Modül keşfetme hatası: ' . $e->getMessage());
        }

        return $this->redirect("{$this->admin_prefix}/modules");
    }

    /**
     * Kategori yönetimi
     */
    public function categories($request)
    {
        // Kategorileri çek ve modül sayılarını hesapla
        $categories = $this->qb->table('module_categories')
            ->leftJoin('modules', 'module_categories.name', '=', 'modules.category')
            ->select([
                'module_categories.*',
                'COUNT(modules.id) as modules_count',
                'SUM(CASE WHEN modules.enabled = 1 AND modules.installed = 1 THEN 1 ELSE 0 END) as active_modules_count'
            ])
            ->groupBy('module_categories.id')
            ->orderBy('module_categories.sort_order')
            ->orderBy('module_categories.display_name')
            ->get();

        return $this->render('admin/modules/categories.twig', [
            'title' => 'Modül Kategorileri',
            'categories' => $categories
        ]);
    }

    /**
     * Sidebar menü öğelerini getir
     */
    public function getSidebarModules()
    {
        return $this->qb->table('modules')
            ->where('show_in_sidebar', '=', 1)
            ->where('enabled', '=', 1)
            ->where('installed', '=', 1)
            ->orderBy('sidebar_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Modül yapılandırması
     */
    public function moduleConfig($request)
    {
        $name = $request->param('name');
        
        try {
            $module = $this->qb->table('modules')
                ->where('name', '=', $name)
                ->first();
                
            if (!$module) {
                throw new \Exception('Modül bulunamadı');
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $config = $_POST;
                unset($config['_token']); // CSRF token varsa kaldır
                
                // Modül özelliklerini güncelle
                $this->qb->table('modules')
                    ->where('name', '=', $name)
                    ->update([
                        'display_name' => $config['display_name'] ?? $module['display_name'],
                        'description' => $config['description'] ?? $module['description'],
                        'category' => $config['category'] ?? $module['category'],
                        'icon' => $config['icon'] ?? $module['icon'],
                        'show_in_sidebar' => isset($config['show_in_sidebar']) ? 1 : 0,
                        'sidebar_order' => (int)($config['sidebar_order'] ?? $module['sidebar_order']),
                        'menu_title' => $config['menu_title'] ?? null,
                        'menu_url' => $config['menu_url'] ?? null,
                        'priority' => (int)($config['priority'] ?? $module['priority']),
                        'load_order' => (int)($config['load_order'] ?? $module['load_order']),
                        'tags' => isset($config['tags']) ? json_encode(explode(',', $config['tags'])) : $module['tags'],
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                
                $this->addFlashMessage('success', 'Modül yapılandırması güncellendi.');
                return $this->redirect("{$this->admin_prefix}/modules/{$name}/config");
            }
            
            $categories = $this->qb->table('module_categories')
                ->orderBy('sort_order')
                ->orderBy('display_name')
                ->get();
            
            return $this->render('admin/modules/config.twig', [
                'title' => $module['display_name'] . ' - Yapılandırma',
                'module' => $module,
                'categories' => $categories,
                'migration_status' => $module['migration_status'] ?? 'uninstalled'
            ]);
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Modül bulunamadı: ' . $e->getMessage());
            return $this->redirect("{$this->admin_prefix}/modules");
        }
    }

    /**
     * Yeni modül oluşturma formu
     */
    public function create($request)
    {
        $categories = $this->qb->table('module_categories')
            ->orderBy('sort_order')
            ->orderBy('display_name')
            ->get();
        
        return $this->render('admin/modules/create.twig', [
            'title' => 'Yeni Modül Oluştur',
            'categories' => $categories,
            'prefix'=> RouteHelper::getAdminPrefix()
        ]);
    }

    /**
     * Yeni modül oluşturma işlemi
     */
    public function store($request)
    {
        try {
            $data = $_POST;
            $moduleName = $data['name'] ?? '';
            
            // Modül adı kontrolü
            if (empty($moduleName)) {
                throw new \Exception('Modül adı gerekli!');
            }
            
            // Modül adını formatla
            $moduleName = $this->formatModuleName($moduleName);
            
            $moduleManager = ModuleManager::getInstance();
            
            // Modül zaten var mı kontrol et
            if ($moduleManager->moduleExists($moduleName)) {
                throw new \Exception("'{$moduleName}' modülü zaten mevcut!");
            }
            
            // Veritabanında da var mı kontrol et
            $existingModule = $this->qb->table('modules')
                ->where('name', '=', $moduleName)
                ->first();
                
            if ($existingModule) {
                throw new \Exception("'{$moduleName}' modülü veritabanında zaten mevcut!");
            }
            
            // Modül konfigürasyonu
            $config = [
                'display_name' => $data['display_name'] ?? $moduleName,
                'description' => $data['description'] ?? $moduleName . ' modülü',
                'version' => $data['version'] ?? '1.0.0',
                'author' => $data['author'] ?? 'MgxR1',
                'category' => $data['category'] ?? 'other',
                'icon' => $data['icon'] ?? 'fas fa-cube',
                'show_in_sidebar' => isset($data['show_in_sidebar']),
                'sidebar_order' => (int)($data['sidebar_order'] ?? 999),
                'menu_title' => $data['menu_title'] ?? null,
                'menu_url' => $data['menu_url'] ?? null,
                'enabled' => false, // Yeni modüller varsayılan olarak pasif
                'has_controller' => isset($data['has_controller']),
                'has_model' => isset($data['has_model']),
                'has_views' => isset($data['has_views']),
                'has_views_admin' => isset($data['has_views_admin']),
                'has_routes' => isset($data['has_routes']),
                'has_config' => isset($data['has_config']),
                'has_migrations' => isset($data['has_migrations']),
                'has_assets' => isset($data['has_assets']),
                'permissions' => [],
                'tags' => !empty($data['tags']) ? explode(',', $data['tags']) : [],
                'min_php_version' => $data['min_php_version'] ?? '7.4',
                'license' => $data['license'] ?? 'MIT',
                'priority' => (int)($data['priority'] ?? 0),
                'load_order' => (int)($data['load_order'] ?? 100)
            ];
            
            // Modülü oluştur
            $result = $moduleManager->createModule($moduleName, $config);
            
            // Veritabanına kaydet
            $this->qb->table('modules')->insert([
                'name' => $moduleName,
                'display_name' => $config['display_name'],
                'description' => $config['description'],
                'version' => $config['version'],
                'author' => $config['author'],
                'category' => $config['category'],
                'icon' => $config['icon'],
                'show_in_sidebar' => $config['show_in_sidebar'] ? 1 : 0,
                'sidebar_order' => $config['sidebar_order'],
                'menu_title' => $config['menu_title'],
                'menu_url' => $config['menu_url'],
                'namespace' => 'Modules\\' . $moduleName,
                'path' => '/Modules/' . $moduleName,
                'enabled' => 0,
                'installed' => 1,
                'auto_discovery' => 0,
                'permissions' => json_encode($config['permissions']),
                'tags' => json_encode($config['tags']),
                'min_php_version' => $config['min_php_version'],
                'license' => $config['license'],
                'priority' => $config['priority'],
                'load_order' => $config['load_order'],
                'install_date' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->addFlashMessage('success', "'{$moduleName}' modülü başarıyla oluşturuldu!");
            return $this->redirect("{$this->admin_prefix}/modules/" . $moduleName);

        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Modül oluşturma hatası: ' . $e->getMessage());
            return $this->redirect("{$this->admin_prefix}/modules/create");
        }
    }

    /**
     * Modül adını formatla
     */
    private function formatModuleName($name)
    {
        // Sadece harfler, sayılar ve alt çizgi
        $name = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
        
        // İlk harf büyük, geri kalanlar küçük, sonra ucwords
        return ucfirst(strtolower($name));
    }

    /**
     * Modül migration işlemleri
     */
    public function moduleMigration($request)
    {
        header('Content-Type: application/json');
        
        $name = $request->param('name');
        
        try {
            $module = $this->qb->table('modules')
                ->where('name', '=', $name)
                ->first();
                
            if (!$module) {
                echo json_encode(['success' => false, 'message' => 'Modül bulunamadı']);
                return;
            }
            
            $action = $_POST['migration_action'] ?? '';
            
            if (empty($action)) {
                echo json_encode(['success' => false, 'message' => 'Geçersiz işlem']);
                return;
            }
            
            $moduleManager = ModuleManager::getInstance();
            $result = $this->executeMigrationAction($moduleManager, $module, $action);
            
            if ($result['success']) {
                // Modül durumunu güncelle
                $this->qb->table('modules')
                    ->where('name', '=', $name)
                    ->update([
                        'migration_status' => $result['status'] ?? 'unknown',
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                
                echo json_encode([
                    'success' => true, 
                    'message' => $result['message']
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => $result['message']
                ]);
            }
            
        } catch (\Exception $e) {
            echo json_encode([
                'success' => false, 
                'message' => 'Migration hatası: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Migration işlemini çalıştır
     */
    private function executeMigrationAction($moduleManager, $module, $action)
    {
        switch ($action) {
            case 'install':
                return $this->installModuleMigrations($moduleManager, $module);
                
            case 'refresh':
                $uninstallResult = $this->uninstallModuleMigrations($moduleManager, $module);
                if ($uninstallResult['success']) {
                    return $this->installModuleMigrations($moduleManager, $module);
                }
                return $uninstallResult;
                
            case 'rollback':
                return $this->rollbackModuleMigrations($moduleManager, $module);
                
            case 'uninstall':
                return $this->uninstallModuleMigrations($moduleManager, $module);
                
            default:
                return ['success' => false, 'message' => 'Geçersiz migration işlemi'];
        }
    }

    /**
     * Modül migration'larını yükle
     */
    private function installModuleMigrations($moduleManager, $module)
    {
        try {
            $migrationPath = $moduleManager->getModulesPath() . '/' . $module['name'] . '/Migrations';
            
            if (!is_dir($migrationPath)) {
                return ['success' => false, 'message' => 'Migration klasörü bulunamadı: ' . $migrationPath];
            }
            
            $migrations = glob($migrationPath . '/*.sql');
            
            if (empty($migrations)) {
                return ['success' => false, 'message' => 'Migration klasöründe SQL dosyası bulunamadı'];
            }
            
            $executed = 0;
            $errors = [];
            
            // Migration dosyalarını sırala (tarih/sıra önemli)
            sort($migrations);
            
            foreach ($migrations as $migrationFile) {
                $filename = basename($migrationFile);
                $sql = file_get_contents($migrationFile);
                
                if (!empty($sql)) {
                    try {
                        // Debug: SQL içeriğini logla
                        error_log("Migration dosyası: $filename");
                        error_log("SQL içeriği: " . substr($sql, 0, 200) . "...");
                        
                        // SQL komutlarını çalıştır
                        $this->executeSqlStatements($sql);
                        $executed++;
                    } catch (\Exception $e) {
                        $errors[] = "Dosya: $filename - Hata: " . $e->getMessage();
                        error_log("Migration hatası: $filename - " . $e->getMessage());
                    }
                } else {
                    $errors[] = "Dosya: $filename - Boş dosya";
                }
            }
            
            if (!empty($errors)) {
                return [
                    'success' => false, 
                    'message' => 'Migration hatalar ile tamamlandı: ' . implode('; ', $errors)
                ];
            }
            
            return [
                'success' => true, 
                'message' => "$executed migration dosyası başarıyla çalıştırıldı",
                'status' => 'installed'
            ];
            
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Migration yüklenemedi: ' . $e->getMessage()];
        }
    }

    /**
     * Modül migration'larını kaldır
     */
    private function uninstallModuleMigrations($moduleManager, $module)
    {
        try {
            // Modül tablolarını bul ve sil
            $tableName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $module['name']));
            
            // Tablo varsa sil (IF EXISTS zaten ekleniyor executeSqlStatements'ta)
            $this->executeSqlStatements("DROP TABLE `$tableName`");
            
            return [
                'success' => true, 
                'message' => "Modül tabloları başarıyla kaldırıldı",
                'status' => 'uninstalled'
            ];
            
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Migration kaldırılamadı: ' . $e->getMessage()];
        }
    }

    /**
     * Migration'ları geri al
     */
    private function rollbackModuleMigrations($moduleManager, $module)
    {
        try {
            // Bu örnekte basit bir rollback - tabloları truncate et
            $tableName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $module->name)) . 's';
            
            // TRUNCATE komutunu güvenli şekilde çalıştır (tablo varlık kontrolü ile)
            $this->executeSqlStatements("TRUNCATE TABLE `$tableName`");
            
            return [
                'success' => true, 
                'message' => "Migration geri alma işlemi başarıyla tamamlandı",
                'status' => 'rolled_back'
            ];
            
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Migration geri alınamadı: ' . $e->getMessage()];
        }
    }

    /**
     * SQL komutlarını çalıştır
     */
    private function executeSqlStatements($sql)
    {
        try {
            // PDO bağlantısı oluştur
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '3306';
            $database = getenv('DB_DATABASE') ?: 'mgxr1_db';
            $username = getenv('DB_USERNAME') ?: 'root';
            $password = getenv('DB_PASSWORD') ?: '';
            
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            $pdo = new \PDO($dsn, $username, $password);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            
            // SQL'i temizle ve satırlara ayır
            $sql = preg_replace('/\/\*[\s\S]*?\*\//', '', $sql); // Yorumları kaldır
            $sql = preg_replace('/^\s*--.*$/m', '', $sql); // Tek satır yorumları kaldır
            
            // Birden fazla SQL komutunu ayır ve çalıştır
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $statement) {
                if (empty($statement)) continue;
                
                try {
                    // Tablo işlemlerini güvenli hale getir
                    if (stripos($statement, 'TRUNCATE TABLE') === 0) {
                        // TRUNCATE için tablo varlık kontrolü
                        $this->executeTruncateWithCheck($pdo, $statement);
                    } 
                    else if (stripos($statement, 'DROP TABLE') === 0) {
                        // DROP TABLE için IF EXISTS kontrolü
                        if (stripos($statement, 'IF EXISTS') === false) {
                            $statement = preg_replace('/DROP\s+TABLE\s+/i', 'DROP TABLE IF EXISTS ', $statement);
                        }
                        $pdo->exec($statement);
                    }
                    else if (stripos($statement, 'DELETE FROM') === 0) {
                        // DELETE işlemi için tablo varlık kontrolü
                        $this->executeDeleteWithCheck($pdo, $statement);
                    }
                    else {
                        // Diğer tüm komutları normal çalıştır (CREATE, INSERT, UPDATE vs.)
                        $pdo->exec($statement);
                    }
                } catch (\PDOException $e) {
                    // Tablo bulunamadı hatalarını yok say
                    if ($e->getCode() == '42S02') { // Table doesn't exist
                        error_log("Tablo bulunamadı hatası yoksayıldı: " . $e->getMessage());
                        continue; // Bu komutu atla, devam et
                    }
                    // Diğer hataları fırlat
                    throw $e;
                }
            }
            
        } catch (\PDOException $e) {
            throw new \Exception('SQL çalıştırma hatası: ' . $e->getMessage());
        }
    }

    /**
     * Tablo varlık kontrolü ile DELETE işlemi
     */
    private function executeDeleteWithCheck($pdo, $statement)
    {
        // DELETE FROM tabloadi formatından tablo adını çıkar
        if (preg_match('/DELETE\s+FROM\s+`?(\w+)`?/i', $statement, $matches)) {
            $tableName = $matches[1];
            
            // Tablo var mı kontrol et
            if ($this->tableExists($pdo, $tableName)) {
                $pdo->exec($statement);
            }
            // Tablo yoksa hiçbir şey yapma (hata vermeme)
        }
    }

    /**
     * Tablo varlık kontrolü ile TRUNCATE işlemi
     */
    private function executeTruncateWithCheck($pdo, $statement)
    {
        // TRUNCATE TABLE tabloadi formatından tablo adını çıkar
        if (preg_match('/TRUNCATE\s+TABLE\s+(?:IF\s+EXISTS\s+)?`?(\w+)`?/i', $statement, $matches)) {
            $tableName = $matches[1];
            
            // Tablo var mı kontrol et
            $checkSql = "SELECT COUNT(*) FROM information_schema.tables 
                        WHERE table_schema = ? AND table_name = ?";
            $stmt = $pdo->prepare($checkSql);
            $stmt->execute([getenv('DB_DATABASE') ?: 'mgxr1_db', $tableName]);
            $exists = $stmt->fetchColumn() > 0;
            
            if ($exists) {
                $pdo->exec($statement);
            }
            // Tablo yoksa hiçbir şey yapma (hata vermeme)
        }
    }

    /**
     * Tablo varlık kontrolü
     */
    private function tableExists($pdo, $tableName)
    {
        $checkSql = "SELECT COUNT(*) FROM information_schema.tables 
                    WHERE table_schema = ? AND table_name = ?";
        $stmt = $pdo->prepare($checkSql);
        $stmt->execute([getenv('DB_DATABASE') ?: 'mgxr1_db', $tableName]);
        return $stmt->fetchColumn() > 0;
    }


}