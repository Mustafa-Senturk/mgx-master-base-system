<?php

namespace Core\Modules;

use Mgx\Router\Router;

class ModuleManager
{
    private static $instance = null;
    private $loadedModules = [];
    private $moduleCache = [];
    private $modulesPath;
    
    public function __construct($modulesPath = null)
    {
        $this->modulesPath = $modulesPath ?: __DIR__ . '/../../Modules';
    }
    
    public function getModulesPath()
    {
        return $this->modulesPath;
    }
    
    public static function getInstance($modulesPath = null)
    {
        if (self::$instance === null) {
            self::$instance = new self($modulesPath);
        }
        return self::$instance;
    }
    
    /**
     * Tüm modülleri keşfet ve yükle
     */
    public function discoverModules()
    {
        if (!is_dir($this->modulesPath)) {
            return [];
        }
        
        $modules = [];
        $moduleDirectories = scandir($this->modulesPath);
        
        foreach ($moduleDirectories as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }
            
            $modulePath = $this->modulesPath . '/' . $dir;
            if (is_dir($modulePath)) {
                $moduleInfo = $this->getModuleInfo($dir);
                if ($moduleInfo) {
                    $modules[$dir] = $moduleInfo;
                }
            }
        }
        
        return $modules;
    }
    
    /**
     * Modül bilgilerini al
     */
    public function getModuleInfo($moduleName)
    {
        $modulePath = $this->modulesPath . '/' . $moduleName;
        $moduleJsonPath = $modulePath . '/module.json';
        
        // module.json dosyası var mı kontrol et
        if (!file_exists($moduleJsonPath)) {
            // Yoksa default bilgiler oluştur
            return [
                'name' => $moduleName,
                'version' => '1.0.0',
                'description' => ucfirst($moduleName) . ' modülü',
                'enabled' => true,
                'path' => $modulePath,
                'auto_generated' => true
            ];
        }
        
        // module.json dosyasını oku
        $moduleInfo = json_decode(file_get_contents($moduleJsonPath), true);
        if ($moduleInfo) {
            $moduleInfo['path'] = $modulePath;
            return $moduleInfo;
        }
        
        return null;
    }
    
    /**
     * Templates template'lerini oluştur
     */
    private function createViewTemplates($moduleName, $modulePath, $config)
    {
        $lowerName = strtolower($moduleName);
        $displayName = $config['display_name'] ?? ucfirst($moduleName);
        
        // Templates dizinini oluştur - Doğru path
        $viewPath = __DIR__ . '/../../Templates/' . $lowerName;
        
        if (!is_dir($viewPath)) {
            $created = mkdir($viewPath, 0755, true);
            if (!$created) {
                $error = error_get_last();
                throw new \Exception("Failed to create Templates directory: $viewPath. Error: " . ($error['message'] ?? 'Unknown error'));
            }
        }
        
        // Index view
        $indexContent = $this->getIndexViewTemplate($moduleName, $displayName);
        $indexResult = file_put_contents($viewPath . '/index.twig', $indexContent);
        if ($indexResult === false) {
            throw new \Exception("Failed to write index.twig to: $viewPath");
        }
        
        // Show view
        $showContent = $this->getShowViewTemplate($moduleName, $displayName);
        $showResult = file_put_contents($viewPath . '/show.twig', $showContent);
        if ($showResult === false) {
            throw new \Exception("Failed to write show.twig to: $viewPath");
        }
        
        
    }

    /**
     * View Admin template'lerini oluştur
     */

    private function createViewAdminTemplates($moduleName, $modulePath, $config)
    {
        $lowerName = strtolower($moduleName);
        $displayName = $config['display_name'] ?? ucfirst($moduleName);
        
        // Templates dizinini oluştur - Doğru path
        $viewPath = __DIR__ . '/../../Templates/' . $lowerName.'/admin';
        
        if (!is_dir($viewPath)) {
            $created = mkdir($viewPath, 0755, true);
            if (!$created) {
                $error = error_get_last();
                throw new \Exception("Failed to create Templates directory: $viewPath. Error: " . ($error['message'] ?? 'Unknown error'));
            }
        }
        
        // Index view
        $indexContent = $this->getIndexViewAdminTemplate($moduleName, $displayName);
        $indexResult = file_put_contents($viewPath . '/index.twig', $indexContent);
        if ($indexResult === false) {
            throw new \Exception("Failed to write index.twig to: $viewPath");
        }
        
        // Create view
        $createContent = $this->getCreateViewAdminTemplate($moduleName, $displayName);
        $createResult = file_put_contents($viewPath . '/create.twig', $createContent);
        if ($createResult === false) {
            throw new \Exception("Failed to write create.twig to: $viewPath");
        }
        
        // Show view
        $showContent = $this->getShowViewAdminTemplate($moduleName, $displayName);
        $showResult = file_put_contents($viewPath . '/show.twig', $showContent);
        if ($showResult === false) {
            throw new \Exception("Failed to write show.twig to: $viewPath");
        }
        
        // Edit view
        $editContent = $this->getEditViewAdminTemplate($moduleName, $displayName);
        $editResult = file_put_contents($viewPath . '/edit.twig', $editContent);
        if ($editResult === false) {
            throw new \Exception("Failed to write edit.twig to: $viewPath");
        }
    }


    
    /**
     * Index view template
     */
    private function getIndexViewTemplate($moduleName, $displayName)
    {
        $lowerName = strtolower($moduleName);
        
        return "{% extends \"layouts/main.twig\" %}
{% block title %}{$displayName} Yönetimi{% endblock %}
{% block content %}
<div class=\"container-fluid py-4\">
    <div class=\"row\">
        <div class=\"col-12\">
            <!-- Başlık -->
            <div class=\"d-flex justify-content-between align-items-center mb-4\">
                <h1 class=\"h3 mb-0\">
                    <i class=\"fas fa-list me-2\"></i>{$displayName} Yönetimi
                </h1>
                <a href=\"{{ admin_prefix }}/{$lowerName}/create\" class=\"btn btn-primary\">
                    <i class=\"fas fa-plus\"></i> Yeni {$displayName} Ekle
                </a>
            </div>

            <!-- Flash Messages -->
            {% for message in flash_messages %}
                <div class=\"alert alert-{{ message.type == 'error' ? 'danger' : message.type }} alert-dismissible fade show\" role=\"alert\">
                    {{ message.message }}
                    <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
                </div>
            {% endfor %}

            <!-- {$displayName} Listesi -->
            <div class=\"card\">
                <div class=\"card-header\">
                    <h5 class=\"card-title mb-0\">
                        <i class=\"fas fa-list me-2\"></i>{$displayName} Listesi
                    </h5>
                </div>
                <div class=\"card-body\">
                    {% if items and items|length > 0 %}
                        <div class=\"table-responsive\">
                            <table class=\"table table-striped table-hover\">
                                <thead class=\"table-light\">
                                    <tr>
                                        <th>ID</th>
                                        <th>Başlık</th>
                                        <th>Oluşturma Tarihi</th>
                                        <th width=\"150\">İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {% for item in items %}
                                        <tr>
                                            <td>{{ item.id }}</td>
                                            <td>{{ item.title ?? item.name ?? 'Başlık Yok' }}</td>
                                            <td>{{ item.created_at|date('d.m.Y H:i') }}</td>
                                            <td>
                                                <div class=\"btn-group btn-group-sm\" role=\"group\">
                                                    <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}\" class=\"btn btn-outline-info\" title=\"Görüntüle\">
                                                        <i class=\"fas fa-eye\"></i>
                                                    </a>
                                                    <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/edit\" class=\"btn btn-outline-warning\" title=\"Düzenle\">
                                                        <i class=\"fas fa-edit\"></i>
                                                    </a>
                                                    <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/delete\" class=\"d-inline\">
                                                        <button type=\"submit\" class=\"btn btn-outline-danger\" title=\"Sil\"
                                                                onclick=\"return confirm('Bu kaydı silmek istediğinizden emin misiniz?')\">
                                                            <i class=\"fas fa-trash\"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    {% endfor %}
                                </tbody>
                            </table>
                        </div>
                    {% else %}
                        <div class=\"text-center py-5\">
                            <i class=\"fas fa-inbox fa-3x text-muted mb-3\"></i>
                            <h5 class=\"text-muted\">Henüz {$displayName} Yok</h5>
                            <p class=\"text-muted\">İlk {$displayName}'nızı oluşturmak için aşağıdaki butonu kullanın.</p>
                            <a href=\"{{ admin_prefix }}/{$lowerName}/create\" class=\"btn btn-primary\">
                                <i class=\"fas fa-plus\"></i> Yeni {$displayName} Ekle
                            </a>
                        </div>
                    {% endif %}
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
";
    }
    
 
    /**
     * Index view Admin template
     */
    private function getIndexViewAdminTemplate($moduleName, $displayName)
    {
        $lowerName = strtolower($moduleName);

        return "{% extends \"admin/base.twig\" %}
{% block title %}{$displayName} Yönetimi{% endblock %}
{% block content %}
<div class=\"container-fluid py-4\">
    <div class=\"row\">
        <div class=\"col-12\">
            <!-- Başlık -->
            <div class=\"d-flex justify-content-between align-items-center mb-4\">
                <h1 class=\"h3 mb-0\">
                    <i class=\"fas fa-list me-2\"></i>{$displayName} Yönetimi
                </h1>
                <a href=\"{{ admin_prefix }}/{$lowerName}/create\" class=\"btn btn-primary\">
                    <i class=\"fas fa-plus\"></i> Yeni {$displayName} Ekle
                </a>
            </div>

            <!-- Flash Messages -->
            {% for message in flash_messages %}
                <div class=\"alert alert-{{ message.type == 'error' ? 'danger' : message.type }} alert-dismissible fade show\" role=\"alert\">
                    {{ message.message }}
                    <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
                </div>
            {% endfor %}

            <!-- {$displayName} Listesi -->
            <div class=\"card\">
                <div class=\"card-header\">
                    <h5 class=\"card-title mb-0\">
                        <i class=\"fas fa-list me-2\"></i>{$displayName} Listesi
                    </h5>
                </div>
                <div class=\"card-body\">
                    {% if items and items|length > 0 %}
                        <div class=\"table-responsive\">
                            <table class=\"table table-striped table-hover\">
                                <thead class=\"table-light\">
                                    <tr>
                                        <th>ID</th>
                                        <th>Başlık</th>
                                        <th>Oluşturma Tarihi</th>
                                        <th width=\"150\">İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {% for item in items %}
                                        <tr>
                                            <td>{{ item.id }}</td>
                                            <td>{{ item.title ?? item.name ?? 'Başlık Yok' }}</td>
                                            <td>{{ item.created_at|date('d.m.Y H:i') }}</td>
                                            <td>
                                                <div class=\"btn-group btn-group-sm\" role=\"group\">
                                                    <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}\" class=\"btn btn-outline-info\" title=\"Görüntüle\">
                                                        <i class=\"fas fa-eye\"></i>
                                                    </a>
                                                    <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/edit\" class=\"btn btn-outline-warning\" title=\"Düzenle\">
                                                        <i class=\"fas fa-edit\"></i>
                                                    </a>
                                                    <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/delete\" class=\"d-inline\">
                                                        <button type=\"submit\" class=\"btn btn-outline-danger\" title=\"Sil\"
                                                                onclick=\"return confirm('Bu kaydı silmek istediğinizden emin misiniz?')\">
                                                            <i class=\"fas fa-trash\"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    {% endfor %}
                                </tbody>
                            </table>
                        </div>
                    {% else %}
                        <div class=\"text-center py-5\">
                            <i class=\"fas fa-inbox fa-3x text-muted mb-3\"></i>
                            <h5 class=\"text-muted\">Henüz {$displayName} Yok</h5>
                            <p class=\"text-muted\">İlk {$displayName}'nızı oluşturmak için aşağıdaki butonu kullanın.</p>
                            <a href=\"{{ admin_prefix }}/{$lowerName}/create\" class=\"btn btn-primary\">
                                <i class=\"fas fa-plus\"></i> Yeni {$displayName} Ekle
                            </a>
                        </div>
                    {% endif %}
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
";
    }
    

    /**
     * Create view template
     */
    private function getCreateViewAdminTemplate($moduleName, $displayName)
    {
        $lowerName = strtolower($moduleName);

        return "{% extends \"admin/base.twig\" %}

{% block title %}Yeni {$displayName} Ekle{% endblock %}

{% block content %}
<div class=\"container-fluid py-4\">
    <div class=\"row justify-content-center\">
        <div class=\"col-12\">
            <!-- Başlık -->
            <div class=\"d-flex justify-content-between align-items-center mb-4\">
                <h1 class=\"h3 mb-0\">
                    <i class=\"fas fa-plus me-2\"></i>Yeni {$displayName} Ekle
                </h1>
                <a href=\"{{ admin_prefix }}/{$lowerName}\" class=\"btn btn-outline-secondary\">
                    <i class=\"fas fa-arrow-left\"></i> Geri Dön
                </a>
            </div>

            <!-- Flash Messages -->
            {% for message in flash_messages %}
                <div class=\"alert alert-{{ message.type == 'error' ? 'danger' : message.type }} alert-dismissible fade show\" role=\"alert\">
                    {{ message.message }}
                    <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
                </div>
            {% endfor %}

            <!-- Form -->
            <div class=\"card\">
                <div class=\"card-header\">
                    <h5 class=\"card-title mb-0\">
                        <i class=\"fas fa-edit me-2\"></i>{$displayName} Bilgileri
                    </h5>
                </div>
                <div class=\"card-body\">
                    <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/store\">
                        <div class=\"mb-3\">
                            <label for=\"title\" class=\"form-label\">Başlık <span class=\"text-danger\">*</span></label>
                            <input type=\"text\" class=\"form-control\" id=\"title\" name=\"title\" required>
                        </div>
                        
                        <div class=\"mb-3\">
                            <label for=\"content\" class=\"form-label\">İçerik</label>
                            <textarea class=\"form-control\" id=\"content\" name=\"content\" rows=\"5\" placeholder=\"{$displayName} içeriğini buraya yazın...\"></textarea>
                        </div>
                        
                        <div class=\"mb-3\">
                            <div class=\"form-check\">
                                <input class=\"form-check-input\" type=\"checkbox\" id=\"is_active\" name=\"is_active\" value=\"1\" checked>
                                <label class=\"form-check-label\" for=\"is_active\">
                                    Aktif
                                </label>
                            </div>
                        </div>
                        
                        <div class=\"d-flex justify-content-between align-items-center\">
                            <small class=\"text-muted\">
                                <i class=\"fas fa-info-circle me-1\"></i>
                                <span class=\"text-danger\">*</span> zorunlu alanları belirtir
                            </small>
                            <div>
                                <a href=\"{{ admin_prefix }}/{$lowerName}\" class=\"btn btn-secondary me-2\">
                                    <i class=\"fas fa-times\"></i> İptal
                                </a>
                                <button type=\"submit\" class=\"btn btn-primary\">
                                    <i class=\"fas fa-save\"></i> Kaydet
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
";
    }
    
    /**
     * Show view template
     */
    private function getShowViewTemplate($moduleName, $displayName)
    {
        $lowerName = strtolower($moduleName);
        
        return "{% extends \"layouts/main.twig\" %}

{% block title %}{$displayName} Detayı{% endblock %}

{% block content %}
<div class=\"container-fluid py-4\">
    <div class=\"row justify-content-center\">
        <div class=\"col-md-10\">
            <!-- Başlık -->
            <div class=\"d-flex justify-content-between align-items-center mb-4\">
                <h1 class=\"h3 mb-0\">
                    <i class=\"fas fa-eye me-2\"></i>{$displayName} Detayı
                </h1>
                <div class=\"btn-group\">
                    <a href=\"{{ admin_prefix }}/{$lowerName}\" class=\"btn btn-outline-secondary\">
                        <i class=\"fas fa-arrow-left\"></i> Listeye Dön
                    </a>
                    <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/edit\" class=\"btn btn-outline-primary\">
                        <i class=\"fas fa-edit\"></i> Düzenle
                    </a>
                </div>
            </div>

            <!-- Flash Messages -->
            {% for message in flash_messages %}
                <div class=\"alert alert-{{ message.type == 'error' ? 'danger' : message.type }} alert-dismissible fade show\" role=\"alert\">
                    {{ message.message }}
                    <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
                </div>
            {% endfor %}

            <div class=\"row\">
                <!-- Ana İçerik -->
                <div class=\"col-md-8\">
                    <div class=\"card\">
                        <div class=\"card-header\">
                            <h5 class=\"card-title mb-0\">
                                <i class=\"fas fa-info me-2\"></i>{$displayName} Bilgileri
                            </h5>
                        </div>
                        <div class=\"card-body\">
                            <h3 class=\"mb-3\">{{ item.title ?? item.name ?? 'Başlık Yok' }}</h3>
                            
                            {% if item.content %}
                                <div class=\"mt-4\">
                                    <h5 class=\"text-muted\">İçerik:</h5>
                                    <div class=\"border rounded p-3 bg-light\">
                                        {{ item.content|nl2br }}
                                    </div>
                                </div>
                            {% endif %}
                        </div>
                    </div>
                </div>
                
                <!-- Yan Panel -->
                <div class=\"col-md-4\">
                    <div class=\"card\">
                        <div class=\"card-header\">
                            <h5 class=\"card-title mb-0\">
                                <i class=\"fas fa-info-circle me-2\"></i>Detaylar
                            </h5>
                        </div>
                        <div class=\"card-body\">
                            <table class=\"table table-borderless table-sm\">
                                <tr>
                                    <th width=\"40%\">ID:</th>
                                    <td>{{ item.id }}</td>
                                </tr>
                                {% if item.is_active is defined %}
                                <tr>
                                    <th>Durum:</th>
                                    <td>
                                        <span class=\"badge bg-{{ item.is_active ? 'success' : 'secondary' }}\">
                                            {{ item.is_active ? 'Aktif' : 'Pasif' }}
                                        </span>
                                    </td>
                                </tr>
                                {% endif %}
                                {% if item.created_at %}
                                <tr>
                                    <th>Oluşturma:</th>
                                    <td>
                                        <small>{{ item.created_at|date('d.m.Y H:i') }}</small>
                                    </td>
                                </tr>
                                {% endif %}
                                {% if item.updated_at %}
                                <tr>
                                    <th>Güncellenme:</th>
                                    <td>
                                        <small>{{ item.updated_at|date('d.m.Y H:i') }}</small>
                                    </td>
                                </tr>
                                {% endif %}
                            </table>
                        </div>
                    </div>

                    <!-- İşlemler -->
                    <div class=\"card mt-3\">
                        <div class=\"card-header\">
                            <h5 class=\"card-title mb-0\">
                                <i class=\"fas fa-cogs me-2\"></i>İşlemler
                            </h5>
                        </div>
                        <div class=\"card-body\">
                            <div class=\"d-grid gap-2\">
                                <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/edit\" class=\"btn btn-outline-primary\">
                                    <i class=\"fas fa-edit\"></i> Düzenle
                                </a>
                                <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/delete\" class=\"d-inline\">
                                    <button type=\"submit\" class=\"btn btn-outline-danger w-100\" 
                                            onclick=\"return confirm('Bu kaydı silmek istediğinizden emin misiniz?')\">
                                        <i class=\"fas fa-trash\"></i> Sil
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
";
    }
    
    private function getShowViewAdminTemplate($moduleName, $displayName)
    {
        $lowerName = strtolower($moduleName);
        
        return "{% extends \"admin/base.twig\" %}

{% block title %}{$displayName} Görüntüle{% endblock %}

{% block content %}
<div class=\"container-fluid py-4\">
    <div class=\"row\">
        <div class=\"col-md-12\">
            <div class=\"card\">
                <div class=\"card-header\">
                    <h5 class=\"card-title mb-0\">
                        <i class=\"fas fa-eye me-2\"></i>{$displayName} Detayları
                    </h5>
                </div>
                <div class=\"card-body\">
                    <table class=\"table table-bordered\">
                        <tr>
                            <th width=\"40%\">ID:</th>
                            <td>{{ item.id }}</td>
                        </tr>
                        {% if item.is_active is defined %}
                        <tr>
                            <th>Durum:</th>
                            <td>
                                <span class=\"badge bg-{{ item.is_active ? 'success' : 'secondary' }}\">
                                    {{ item.is_active ? 'Aktif' : 'Pasif' }}
                                </span>
                            </td>
                        </tr>
                        {% endif %}
                        {% if item.created_at %}
                        <tr>
                            <th>Oluşturma:</th>
                            <td>
                                <small>{{ item.created_at|date('d.m.Y H:i') }}</small>
                            </td>
                        </tr>
                        {% endif %}
                        {% if item.updated_at %}
                        <tr>
                            <th>Güncellenme:</th>
                            <td>
                                <small>{{ item.updated_at|date('d.m.Y H:i') }}</small>
                            </td>
                        </tr>
                        {% endif %}
                    </table>
                </div>
            </div>

            <!-- İşlemler -->
            <div class=\"card mt-3\">
                <div class=\"card-header\">
                    <h5 class=\"card-title mb-0\">
                        <i class=\"fas fa-cogs me-2\"></i>İşlemler
                    </h5>
                </div>
                <div class=\"card-body\">
                    <div class=\"d-grid gap-2\">
                        <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/edit\" class=\"btn btn-outline-primary\">
                            <i class=\"fas fa-edit\"></i> Düzenle
                        </a>
                        <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/delete\" class=\"d-inline\">
                            <button type=\"submit\" class=\"btn btn-outline-danger w-100\" 
                                    onclick=\"return confirm('Bu kaydı silmek istediğinizden emin misiniz?')\">
                                <i class=\"fas fa-trash\"></i> Sil
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
";
    }

    private function getEditViewAdminTemplate($moduleName, $displayName)
    {
        $lowerName = strtolower($moduleName);

        return "{% extends \"admin/base.twig\" %}

{% block title %}{$displayName} Düzenle{% endblock %}

{% block content %}
<div class=\"container-fluid py-4\">
    <div class=\"row justify-content-center\">
        <div class=\"col-md-10\">
            <!-- Başlık -->
            <div class=\"d-flex justify-content-between align-items-center mb-4\">
                <h1 class=\"h3 mb-0\">
                    <i class=\"fas fa-edit me-2\"></i>{$displayName} Düzenle
                </h1>
                <div class=\"btn-group\">
                    <a href=\"{{ admin_prefix }}/{$lowerName}\" class=\"btn btn-outline-secondary\">
                        <i class=\"fas fa-arrow-left\"></i> Listeye Dön
                    </a>
                    <a href=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}\" class=\"btn btn-outline-info\">
                        <i class=\"fas fa-eye\"></i> Görüntüle
                    </a>
                </div>
            </div>

            <!-- Flash Messages -->
            {% for message in flash_messages %}
                <div class=\"alert alert-{{ message.type == 'error' ? 'danger' : message.type }} alert-dismissible fade show\" role=\"alert\">
                    {{ message.message }}
                    <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
                </div>
            {% endfor %}

            <div class=\"row\">
                <!-- Form -->
                <div class=\"col-md-8\">
                    <div class=\"card\">
                        <div class=\"card-header\">
                            <h5 class=\"card-title mb-0\">
                                <i class=\"fas fa-edit me-2\"></i>{$displayName} Bilgilerini Düzenle
                            </h5>
                        </div>
                        <div class=\"card-body\">
                            <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/update\">
                                <div class=\"mb-3\">
                                    <label for=\"title\" class=\"form-label\">Başlık <span class=\"text-danger\">*</span></label>
                                    <input type=\"text\" class=\"form-control\" id=\"title\" name=\"title\" 
                                           value=\"{{ item.title ?? item.name ?? '' }}\" required>
                                </div>
                                
                                <div class=\"mb-3\">
                                    <label for=\"content\" class=\"form-label\">İçerik</label>
                                    <textarea class=\"form-control\" id=\"content\" name=\"content\" rows=\"5\" 
                                              placeholder=\"{$displayName} içeriğini buraya yazın...\">{{ item.content ?? '' }}</textarea>
                                </div>
                                
                                <div class=\"mb-3\">
                                    <div class=\"form-check\">
                                        <input class=\"form-check-input\" type=\"checkbox\" id=\"is_active\" name=\"is_active\" 
                                               value=\"1\" {{ (item.is_active ?? true) ? 'checked' : '' }}>
                                        <label class=\"form-check-label\" for=\"is_active\">
                                            Aktif
                                        </label>
                                    </div>
                                </div>
                                
                                <div class=\"d-flex justify-content-between align-items-center\">
                                    <small class=\"text-muted\">
                                        <i class=\"fas fa-info-circle me-1\"></i>
                                        <span class=\"text-danger\">*</span> zorunlu alanları belirtir
                                    </small>
                                    <div>
                                        <a href=\"{{ admin_prefix }}/{$lowerName}\" class=\"btn btn-secondary me-2\">
                                            <i class=\"fas fa-times\"></i> İptal
                                        </a>
                                        <button type=\"submit\" class=\"btn btn-primary\">
                                            <i class=\"fas fa-save\"></i> Güncelle
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Bilgi Paneli -->
                <div class=\"col-md-4\">
                    <div class=\"card\">
                        <div class=\"card-header\">
                            <h5 class=\"card-title mb-0\">
                                <i class=\"fas fa-info-circle me-2\"></i>Kayıt Bilgileri
                            </h5>
                        </div>
                        <div class=\"card-body\">
                            <table class=\"table table-borderless table-sm\">
                                <tr>
                                    <th width=\"40%\">ID:</th>
                                    <td>{{ item.id }}</td>
                                </tr>
                                {% if item.created_at %}
                                <tr>
                                    <th>Oluşturma:</th>
                                    <td>
                                        <small>{{ item.created_at|date('d.m.Y H:i') }}</small>
                                    </td>
                                </tr>
                                {% endif %}
                                {% if item.updated_at %}
                                <tr>
                                    <th>Son Güncelleme:</th>
                                    <td>
                                        <small>{{ item.updated_at|date('d.m.Y H:i') }}</small>
                                    </td>
                                </tr>
                                {% endif %}
                            </table>
                        </div>
                    </div>

                    <!-- Tehlikeli İşlemler -->
                    <div class=\"card mt-3 border-danger\">
                        <div class=\"card-header bg-danger text-white\">
                            <h6 class=\"card-title mb-0\">
                                <i class=\"fas fa-exclamation-triangle me-2\"></i>Tehlikeli İşlemler
                            </h6>
                        </div>
                        <div class=\"card-body\">
                            <p class=\"text-muted small mb-3\">
                                Bu işlemler geri alınamaz. Dikkatli olun.
                            </p>
                            <form method=\"post\" action=\"{{ admin_prefix }}/{$lowerName}/{{ item.id }}/delete\" class=\"d-inline\">
                                <button type=\"submit\" class=\"btn btn-outline-danger w-100\" 
                                        onclick=\"return confirm('Bu kaydı silmek istediğinizden emin misiniz? Bu işlem geri alınamaz!')\">
                                    <i class=\"fas fa-trash\"></i> Bu Kaydı Sil
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
{% endblock %}
";
    }
    
    /**
     * Migration template oluştur
     */

    private function createMigrationTemplate($moduleName, $modulePath)
    {
        $tableName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $moduleName)) . 's';
        $timestamp = date('Y_m_d_His');
        
        $migrationContent = "

/**
 * {$moduleName} Migration
 * Created: " . date('Y-m-d H:i:s') . "
 */

CREATE TABLE IF NOT EXISTS `{$tableName}` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Index'ler
CREATE INDEX idx_{$tableName}_is_active ON `{$tableName}` (`is_active`);
CREATE INDEX idx_{$tableName}_created_at ON `{$tableName}` (`created_at`);
";
        
        file_put_contents($modulePath . '/Migrations/' . $timestamp . '_create_' . $tableName . '_table.sql', $migrationContent);
        
        return true;
    }
    
    /**
     * Modülü lazy load ile yükle
     */
    public function loadModule($moduleName, Router $router)
    {
        if (isset($this->loadedModules[$moduleName])) {
            return $this->loadedModules[$moduleName];
        }
        
        $moduleInfo = $this->getModuleInfo($moduleName);
        if (!$moduleInfo || !$moduleInfo['enabled']) {
            return false;
        }
        
        $modulePath = $moduleInfo['path'];
        
        // 1. Autoloader'a modül namespace'ini ekle
        $this->registerModuleNamespace($moduleName, $modulePath);
        
        // 2. Modül route'larını yükle (lazy loading)
        $this->loadModuleRoutes($moduleName, $modulePath, $router);
        
        // 3. Modül config'ini yükle
        $this->loadModuleConfig($moduleName, $modulePath);
        
        $moduleInfo['loaded'] = true;
        $this->loadedModules[$moduleName] = $moduleInfo;
        
        return $moduleInfo;
    }
    
    /**
     * Modül namespace'ini kaydet
     */
    private function registerModuleNamespace($moduleName, $modulePath)
    {
        // Composer autoloader'a PSR-4 namespace ekle
        $loader = require __DIR__ . '/../../vendor/autoload.php';
        
        if (method_exists($loader, 'addPsr4')) {
            $loader->addPsr4("Modules\\{$moduleName}\\", $modulePath . '/');
        }
    }
    
    /**
     * Modül route'larını lazy load ile yükle
     */
    private function loadModuleRoutes($moduleName, $modulePath, Router $router)
    {
        $routesPath = $modulePath . '/Routes';
        
        if (!is_dir($routesPath)) {
            return;
        }
        
        // Routes klasöründeki tüm route dosyalarını yükle
        $routeFiles = glob($routesPath . '/*Routes.php');
        
        foreach ($routeFiles as $routeFile) {
            $routeClassName = $this->getRouteClassName($moduleName, $routeFile);
            
            if ($routeClassName && class_exists($routeClassName)) {
                // Route sınıfının register metodunu çağır
                if (method_exists($routeClassName, 'register')) {
                    $routeClassName::register($router);
                }
            }
        }
    }
    
    /**
     * Route dosyasından sınıf adını çıkar
     */
    private function getRouteClassName($moduleName, $routeFile)
    {
        $fileName = basename($routeFile, '.php');
        return "Modules\\{$moduleName}\\Routes\\{$fileName}";
    }
    
    /**
     * Modül config'ini yükle
     */
    private function loadModuleConfig($moduleName, $modulePath)
    {
        $configPath = $modulePath . '/Config/module.php';
        
        if (file_exists($configPath)) {
            $config = require $configPath;
            
            // Global config'e ekle
            if (!isset($GLOBALS['module_configs'])) {
                $GLOBALS['module_configs'] = [];
            }
            
            $GLOBALS['module_configs'][$moduleName] = $config;
        }
    }
    
    /**
     * Tüm aktif modülleri yükle
     */
    public function loadAllModules(Router $router)
    {

        $modules = $this->discoverModules();
        
        foreach ($modules as $moduleName => $moduleInfo) {
            if ($moduleInfo['enabled']) {
                $this->loadModule($moduleName, $router);
            }
        }
        
        return $this->loadedModules;
        

    }
    
    /**
     * Modül durumunu değiştir
     */
    public function toggleModule($moduleName, $enabled = null)
    {
        $moduleInfo = $this->getModuleInfo($moduleName);
        if (!$moduleInfo) {
            return false;
        }
        
        $moduleJsonPath = $moduleInfo['path'] . '/module.json';
        
        // enabled durumunu değiştir
        if ($enabled !== null) {
            $moduleInfo['enabled'] = $enabled;
        } else {
            $moduleInfo['enabled'] = !$moduleInfo['enabled'];
        }
        
        // module.json'u güncelle
        unset($moduleInfo['path']);
        file_put_contents($moduleJsonPath, json_encode($moduleInfo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return true;
    }
    
    /**
     * Yüklenen modülleri getir
     */
    public function getLoadedModules()
    {
        return $this->loadedModules;
    }
    
    /**
     * Tüm modülleri getir
     */
    public function getAllModules()
    {
        return $this->discoverModules();
    }
    
    /**
     * Modül var mı kontrol et
     */
    public function moduleExists($moduleName)
    {
        return is_dir($this->modulesPath . '/' . $moduleName);
    }
    
    /**
     * Yeni modül oluştur (Geliştirilmiş versiyon)
     */
    public function createModule($moduleName, $moduleInfo = [])
    {
        $modulePath = $this->modulesPath . '/' . $moduleName;
        
        if ($this->moduleExists($moduleName)) {
            throw new \Exception("Module '$moduleName' already exists!");
        }
        
        // Varsayılan konfigürasyon
        $defaultInfo = [
            'name' => $moduleName,
            'display_name' => $moduleInfo['display_name'] ?? ucfirst($moduleName),
            'version' => $moduleInfo['version'] ?? '1.0.0',
            'description' => $moduleInfo['description'] ?? ucfirst($moduleName) . ' modülü',
            'author' => $moduleInfo['author'] ?? 'MgxR1',
            'category' => $moduleInfo['category'] ?? 'other',
            'icon' => $moduleInfo['icon'] ?? 'fas fa-cube',
            'show_in_sidebar' => $moduleInfo['show_in_sidebar'] ?? false,
            'sidebar_order' => $moduleInfo['sidebar_order'] ?? 999,
            'menu_title' => $moduleInfo['menu_title'] ?? null,
            'menu_url' => $moduleInfo['menu_url'] ?? null,
            'enabled' => $moduleInfo['enabled'] ?? false,
            'dependencies' => $moduleInfo['dependencies'] ?? [],
            'permissions' => $moduleInfo['permissions'] ?? [],
            'tags' => $moduleInfo['tags'] ?? [],
            'min_php_version' => $moduleInfo['min_php_version'] ?? '7.4',
            'license' => $moduleInfo['license'] ?? 'MIT',
            'priority' => $moduleInfo['priority'] ?? 0,
            'load_order' => $moduleInfo['load_order'] ?? 100,
            'routes' => $moduleInfo['has_routes'] ?? true,
            'has_controller' => $moduleInfo['has_controller'] ?? true,
            'has_model' => $moduleInfo['has_model'] ?? true,
            'has_views' => $moduleInfo['has_views'] ?? true,
            'has_views_admin'=> $moduleInfo['has_views_admin'] ?? true,
            'has_config' => $moduleInfo['has_config'] ?? true,
            'has_migrations' => $moduleInfo['has_migrations'] ?? false,
            'has_assets' => $moduleInfo['has_assets'] ?? false,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Modül dizin yapısını oluştur
        $this->createModuleDirectories($modulePath, $defaultInfo);
        
        // module.json oluştur
        $jsonInfo = $defaultInfo;
        unset($jsonInfo['has_controller'], $jsonInfo['has_model'], $jsonInfo['has_views'], 
              $jsonInfo['has_config'], $jsonInfo['has_migrations'], $jsonInfo['has_assets']);
        
        file_put_contents($modulePath . '/module.json', json_encode($jsonInfo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Template dosyaları oluştur
        $this->createModuleTemplates($moduleName, $modulePath, $defaultInfo);
        
        return $defaultInfo;
    }
    
    /**
     * Modül klasör yapısını oluştur
     */
    private function createModuleDirectories($modulePath, $config)
    {
        $directories = [
            $modulePath,
            $modulePath . '/Controllers',
        ];
        
        if ($config['has_model']) {
            $directories[] = $modulePath . '/Models';
        }
        
        if ($config['has_views']) {
            // Ana Templates dizini zaten var, sadece modül dizinini oluştur
            $viewsDir = __DIR__.'/../../../Templates';
            $moduleViewDir = __DIR__.'/../../../Templates/' . strtolower($config['name']);
            $moduleViewDir = __DIR__.'/../../../Templates/' . strtolower($config['name']). '/admin';
            
            // Ana Templates dizini yoksa oluştur
            if (!is_dir($viewsDir)) {
                $directories[] = $viewsDir;
            }
            
            // Modül view dizinini ekle
            $directories[] = $moduleViewDir;
        }
        if ($config['has_views_admin']) {
            // Ana Templates dizini zaten var, sadece modül dizinini oluştur
            $viewsDir = __DIR__.'/../../../Templates';
            $moduleViewDirBase = __DIR__.'/../../../Templates/' . strtolower($config['name']);
            $moduleViewDirAdmin = __DIR__.'/../../../Templates/' . strtolower($config['name']). '/admin';
            
            // Ana Templates dizini yoksa oluştur
            if (!is_dir($viewsDir)) {
                $directories[] = $viewsDir;
            }
             // Ana Templates dizini yoksa oluştur
            if (!is_dir($moduleViewDirBase)) {
                $directories[] = $moduleViewDirBase;
            }
            
            // Modül view dizinini ekle
            $directories[] = $moduleViewDirAdmin;
        }
        
        if ($config['routes']) {
            $directories[] = $modulePath . '/Routes';
        }
        
        if ($config['has_config']) {
            $directories[] = $modulePath . '/Config';
        }
        
        if ($config['has_migrations']) {
            $directories[] = $modulePath . '/Migrations';
        }
        
        if ($config['has_assets']) {
            $directories[] = $modulePath . '/Assets';
            $directories[] = $modulePath . '/Assets/css';
            $directories[] = $modulePath . '/Assets/js';
            $directories[] = $modulePath . '/Assets/images';
        }
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0755, true)) {
                    throw new \Exception("Failed to create directory: $dir");
                }
            }
        }
    }
    
    /**
     * Modül template dosyalarını oluştur
     */
    private function createModuleTemplates($moduleName, $modulePath, $config = [])
    {
        // Controller template (her zaman oluştur)
        $controllerContent = $this->getControllerTemplate($moduleName, $config);
        file_put_contents($modulePath . '/Controllers/' . $moduleName . 'Controller.php', $controllerContent);


     
        // Admin Controller template (her zaman oluştur)
        $adminControllerContent = $this->getAdminControllerTemplate($moduleName, $config);
        file_put_contents($modulePath . '/Controllers/Admin' . $moduleName . 'Controller.php', $adminControllerContent);

        // Routes template
        if ($config['routes'] ?? true) {
            $routesContent = $this->getRoutesTemplate($moduleName);
            file_put_contents($modulePath . '/Routes/' . $moduleName . 'Routes.php', $routesContent);
        }
        
        // Model template
        if ($config['has_model'] ?? true) {
            $modelContent = $this->getModelTemplate($moduleName);
            file_put_contents($modulePath . '/Models/' . $moduleName . '.php', $modelContent);
        }
        
        // Config template
        if ($config['has_config'] ?? true) {
            $configContent = $this->getConfigTemplate($moduleName, $config);
            file_put_contents($modulePath . '/Config/module.php', $configContent);
        }
        
        // View templates
        if ($config['has_views'] ?? true) {
            $this->createViewTemplates($moduleName, $modulePath, $config);
        }

         // View templates Admin
        if ($config['has_views_admin'] ?? true) {
            $this->createViewAdminTemplates($moduleName, $modulePath, $config);
        }
        
        // Migration template
        if ($config['has_migrations'] ?? false) {
            $this->createMigrationTemplate($moduleName, $modulePath);
        }
    }
    
    private function getControllerTemplate($moduleName, $config = [])
    {
        $displayName = $config['display_name'] ?? ucfirst($moduleName);
        $lowerName = strtolower($moduleName);
        
        return "<?php

namespace Modules\\{$moduleName}\\Controllers;

use Controllers\\BaseController;


class {$moduleName}Controller extends BaseController
{



    /**
     * Modul veritabanı tablo tanımlaması
     */
    protected \$dbTable = '{$lowerName}';   

    /**
     * Ana sayfa - {$displayName} listesi
     */
    public function index(\$request)
    {
        \$items = [];" . "
        \$items = \$this->qb->table(\$this->dbTable)->orderBy('created_at', 'desc')->get();" . "
        return \$this->render('{$lowerName}/index.twig', [
            'title' => '{$displayName} Yönetimi',
            'module_name' => '{$moduleName}',
            'items' => \$items,
            'flash_messages' => \$this->getFlashMessages()
        ]);
    }
    
    
    /**
     * Detay göster
     */
    public function show(\$request)
    {
        \$id = \$request->param('id');
        \$item = \$this->qb->table(\$this->dbTable)->where('id', '=', \$id)->first();
        if (!\$item) {
            \$this->addFlashMessage('error', '{$displayName} bulunamadı.');
            return \$this->redirect('/{$lowerName}');
        }
        return \$this->render('{$lowerName}/show.twig', [
            'title' => '{$displayName} Detayı',
            'item' => \$item,
            'flash_messages' => \$this->getFlashMessages()
        ]);
    }
    
}
";
    }
    


private function getAdminControllerTemplate($moduleName, $config = [])
    {
        $displayName = $config['display_name'] ?? ucfirst($moduleName);
        $lowerName = strtolower($moduleName);
        
        return "<?php

namespace Modules\\{$moduleName}\\Controllers;

use Controllers\\BaseController;
" . ($config['has_model'] ? "use Modules\\{$moduleName}\\Models\\{$moduleName};" : "") . "

class Admin{$moduleName}Controller extends BaseController
{
    /**
     * Ana sayfa - {$displayName} listesi
     */


     /**
     * Modul veritabanı tablo tanımlaması
     */
    protected \$dbTable = '{$lowerName}';   


    public function index(\$request)
    {
        \$items = \$this->qb->table(\$this->dbTable)->orderBy('created_at', 'desc')->get();
        if (!\$items) {
            \$this->addFlashMessage('info', 'Henüz kayıt bulunmamaktadır.');
        }
        return \$this->render('{$lowerName}/admin/index.twig', [
            'title' => '{$displayName} Yönetimi',
            'module_name' => '{$moduleName}',
            'items' => \$items,
            'flash_messages' => \$this->getFlashMessages()
        ]);
    }

    /**
     * Yeni kayıt formu
     */
    public function create(\$request)
    {
        return \$this->render('{$lowerName}/admin/create.twig', [
            'title' => 'Yeni {$displayName} Ekle',
            'flash_messages' => \$this->getFlashMessages()
        ]);
    }
    
    /**
     * Kayıt işlemi
     */
    public function store(\$request)
    {
        try {
            \$data = \$_POST;
            unset(\$data['_token']); // CSRF token varsa kaldır
            \$this->qb->table(\$this->dbTable)->insert(\$data);
            \$this->addFlashMessage('success', '{$displayName} başarıyla eklendi.');
            return \$this->redirect('/{$lowerName}');
            
        } catch (\\Exception \$e) {
            \$this->addFlashMessage('error', 'Hata: ' . \$e->getMessage());
            return \$this->redirect(\"{\$this->admin_prefix}/{$lowerName}/create\");
        }
    }
    
    /**
     * Detay göster
     */
    public function show(\$request)
    {
        \$id = \$request->param('id');
        \$item = \$this->qb->table(\$this->dbTable)->where('id', '=', \$id)->first();
        if (!\$item) {
            \$this->addFlashMessage('error', '{$displayName} bulunamadı.');
            return \$this->redirect('/{$lowerName}');
        }

        return \$this->render('{$lowerName}/admin/show.twig', [
            'title' => '{$displayName} Detayı',
            'item' => \$item,
            'flash_messages' => \$this->getFlashMessages()
        ]);
    }
    
    /**
     * Düzenleme formu
     */
    public function edit(\$request)
    {
        \$id = \$request->param('id');
        \$item = \$this->qb->table(\$this->dbTable)->where('id', '=', \$id)->first();
        if (!\$item) {
            \$this->addFlashMessage('error', '{$displayName} bulunamadı.');
            return \$this->redirect('/{$lowerName}');
        }
        return \$this->render('{$lowerName}/admin/edit.twig', [
            'title' => '{$displayName} Düzenle',
            'item' => \$item,
            'flash_messages' => \$this->getFlashMessages()
        ]);
    }
    
    /**
     * Güncelleme işlemi
     */
    public function update(\$request)
    {
        try {
            \$id = \$request->param('id');
            " . ($config['has_model'] ? 
            "\$item = {$moduleName}::find(\$id);" : 
            "\$item = ['id' => \$id];") . "
            
            \$data = \$_POST;
            unset(\$data['_token']); // CSRF token varsa kaldır
            
            " . ($config['has_model'] ? 
            "\$item->update(\$data);" : 
            "// Model kullanımı aktif değil") . "
            
            \$this->addFlashMessage('success', '{$displayName} başarıyla güncellendi.');
            return \$this->redirect(\"{\$this->admin_prefix}/{$lowerName}/' . \$id . '/edit\");
            
        } catch (\\Exception \$e) {
            \$this->addFlashMessage('error', 'Hata: ' . \$e->getMessage());
            return \$this->redirect(\"{\$this->admin_prefix}/{$lowerName}/' . \$id . '/edit\");
        }
    }
    
    /**
     * Silme işlemi
     */
    public function destroy(\$request)
    {
        try {
            \$id = \$request->param('id');
            \$item = \$this->qb->table(\$this->dbTable)->where('id', '=', \$id)->first();
            if (!\$item) {
                \$this->addFlashMessage('error', '{$displayName} bulunamadı.');
                return \$this->redirect('/{$lowerName}');
            }

            \$this->qb->table(\$this->dbTable)->where('id', '=', \$id)->delete();

            \$this->addFlashMessage('success', '{$displayName} başarıyla silindi.');
            
        } catch (\\Exception \$e) {
            \$this->addFlashMessage('error', 'Hata: ' . \$e->getMessage());
        }

        return \$this->redirect(\"{\$this->admin_prefix}/{$lowerName}\");
    }
}
";
    }
    
    private function getRoutesTemplate($moduleName)
    {
        $lowerName = strtolower($moduleName);
        return "<?php

namespace Modules\\{$moduleName}\\Routes;

use Mgx\\Router\\Router;
use Core\\Helpers\\RouteHelper;
use Modules\\{$moduleName}\\Controllers\\{$moduleName}Controller;
use Modules\\{$moduleName}\\Controllers\\Admin{$moduleName}Controller;

class {$moduleName}Routes
{
    public static function register(Router \$router)
    {
        // {$moduleName} modülü public route'ları
        \$router->group([
            'prefix' => RouteHelper::moduleRoute('{$moduleName}'),
            'namespace' => 'Modules\\{$moduleName}\\Controllers'
        ], function(\$router) {
            // CRUD işlemleri
            \$router->get('/', [{$moduleName}Controller::class, 'index']);
            \$router->get('/{\$id}', [{$moduleName}Controller::class, 'show']);
        });
        
        // Admin route'ları
        \$router->group([
            'prefix' => RouteHelper::moduleAdminRoute('{$moduleName}'),
            'namespace' => 'Modules\\{$moduleName}\\Controllers'
        ], function(\$router) {
            \$router->get('/', [Admin{$moduleName}Controller::class, 'index']);
            \$router->get('/create', [Admin{$moduleName}Controller::class, 'create']);
            \$router->post('/', [Admin{$moduleName}Controller::class, 'store']);
            \$router->get('/{\$id}', [Admin{$moduleName}Controller::class, 'show']);
            \$router->get('/{\$id}/edit', [Admin{$moduleName}Controller::class, 'edit']);
            \$router->put('/{\$id}', [Admin{$moduleName}Controller::class, 'update']);
            \$router->delete('/{\$id}', [Admin{$moduleName}Controller::class, 'destroy']);
        });
    }
}
";
    }
    
    private function getModelTemplate($moduleName)
    {
        return "<?php

namespace Modules\\{$moduleName}\\Models;

use Mgx\\Slimdb\\Model;

class {$moduleName} extends Model
{
    protected \$table = '" . strtolower($moduleName) . "';
    
    protected \$fillable = [
        'title',
        'content',
        'created_at',
        'updated_at'
    ];
    
    protected \$casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
";
    }
    
    private function getConfigTemplate($moduleName, $config = [])
    {
        $displayName = $config['display_name'] ?? ucfirst($moduleName);
        $description = $config['description'] ?? ucfirst($moduleName) . ' modülü';
        $version = $config['version'] ?? '1.0.0';
        $author = $config['author'] ?? 'MgxR1';
        $category = $config['category'] ?? 'other';
        $icon = $config['icon'] ?? 'fas fa-cube';
        $lowerName = strtolower($moduleName);
        
        return "<?php

return [
    'module' => [
        'name' => '{$moduleName}',
        'display_name' => '{$displayName}',
        'description' => '{$description}',
        'version' => '{$version}',
        'author' => '{$author}',
        'category' => '{$category}',
        'icon' => '{$icon}',
        'enabled' => false
    ],
    
    'database' => [
        'migrations' => " . ($config['has_migrations'] ? 'true' : 'false') . ",
        'seeds' => false,
        'table_prefix' => '{$lowerName}_'
    ],
    
    'views' => [
        'enabled' => " . ($config['has_views'] ? 'true' : 'false') . ",
        'path' => '{$lowerName}',
        'theme' => 'default'
    ],
    
    'assets' => [
        'enabled' => " . ($config['has_assets'] ? 'true' : 'false') . ",
        'css' => [],
        'js' => []
    ],
    
    'cache' => [
        'enabled' => true,
        'ttl' => 3600,
        'prefix' => '{$lowerName}_'
    ],
    
    'permissions' => [
        '{$lowerName}.view' => '{$displayName} Görüntüleme',
        '{$lowerName}.create' => '{$displayName} Oluşturma',
        '{$lowerName}.edit' => '{$displayName} Düzenleme',
        '{$lowerName}.delete' => '{$displayName} Silme',
        '{$lowerName}.admin' => '{$displayName} Yönetimi'
    ],
    
    'settings' => [
        // Modül özel ayarları buraya eklenebilir
        'items_per_page' => 10,
        'enable_comments' => false,
        'enable_notifications' => true
    ]
];
";
    }
}
