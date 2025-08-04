<?php

namespace Controllers;

use Models\User;
use Models\UserLog;
use Models\Module;
use Core\Helpers\RouteHelper;
use Core\Logger\Logger;

class UserController extends BaseController
{
    public $logger;

    public function __construct()
    {
        parent::__construct();
        $this->logger =  $this->logger ?? Logger::getInstance();
    }
    /**
     * Kullanıcı listesi
     */
    public function index($request)
    {
        $search = $_GET['search'] ?? '';
        $role = $_GET['role'] ?? '';
        $status = $_GET['status'] ?? '';
        $query = User::query();
        // Arama filtresi
        if ($search) {
            $query->where('username', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('username', 'LIKE', "%{$search}%");
        }
        // Rol filtresi
        if ($role) {
            $query->where('role', '=', $role);
        }
        // Durum filtresi
        if ($status === 'active') {
            $query->where('is_active', '=', 1);
        } elseif ($status === 'inactive') {
            $query->where('is_active', '=', 0);
        }
        
        $users = $query->orderBy('created_at', 'desc')->get();
        // İstatistikler
        $stats = [
            'total' => User::query()->count(),
            'active' => User::active()->count(),
            'inactive' => User::query()->where('is_active', '=', 0)->count(),
            'admins' => User::query()->where('role', '=', 'admin')->count(),
            'editors' => User::query()->where('role', '=', 'editor')->count(),
            'users' => User::query()->where('role', '=', 'user')->count()
        ];

        return $this->render('admin/users/index.twig', [
            'title' => 'Kullanıcı Yönetimi',
            'users' => $users,
            'stats' => $stats,
            'search' => $search,
            'current_role' => $role,
            'current_status' => $status,
            'admin_prefix' => RouteHelper::getAdminPrefix()
        ]);
    }

    /**
     * Yeni kullanıcı oluşturma formu
     */
    public function create($request)
    {
        $roles = [
            'admin' => 'Yönetici',
            'editor' => 'Editör', 
            'user' => 'Kullanıcı'
        ];

        return $this->render('admin/users/create.twig', [
            'title' => 'Yeni Kullanıcı Oluştur',
            'roles' => $roles
        ]);
    }

    /**
     * Kullanıcı kaydetme
     */
    public function store($request)
    {
        try {
            $data = $_POST;
            
            // Validation (basit)
            $errors = [];
            if (empty($data['username'])) $errors[] = 'İsim zorunludur.';
            if (empty($data['username'])) $errors[] = 'Kullanıcı adı zorunludur.';
            if (empty($data['email'])) $errors[] = 'E-posta zorunludur.';
            if (empty($data['password'])) $errors[] = 'Şifre zorunludur.';
            
            // Unique kontrolü
            if (User::query()->where('email', '=', $data['email'])->count() > 0) {
                $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
            }
            if (User::query()->where('username', '=', $data['username'])->count() > 0) {
                $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlashMessage('error', $error);
                }
                return $this->redirect(RouteHelper::adminRoute('users/create'));
            }
            
            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'] ?? 'user',
                'is_active' => isset($data['is_active']) ? 1 : 0,
                'permissions' => []
            ]);
            
            // Varsayılan izinleri uygula
            $user->applyDefaultPermissions();

            // CRUD logu
            $this->logger->crud('CREATE', 'users', $user->id, [
                'user_name' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'created_by' => $this->getCurrentUserId()
            ]);

            $this->addFlashMessage('success', 'Kullanıcı başarıyla oluşturuldu.');
            return $this->redirect(RouteHelper::adminRoute('users'));
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Kullanıcı oluşturulurken hata: ' . $e->getMessage());
            return $this->redirect(RouteHelper::adminRoute('users/create'));
        }
        
    }

    /**
     * Kullanıcı detayları
     */
    public function show($request)
    {
        $id = $request->param('id');
        
        // Debug: ID'yi kontrol et
        if (!$id) {
            $this->addFlashMessage('error', 'Kullanıcı ID bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        
        try {
            // Debug: Kullanıcıyı bulmaya çalış
            $user = User::find($id);
            if (!$user) {
                $this->addFlashMessage('error', 'Kullanıcı bulunamadı (ID: ' . $id . ')');
                return $this->redirect(RouteHelper::adminRoute('users'));
            }
            
            // Kullanıcı loglarını al (son 10 tanesi)
            $userLogs = UserLog::query()->where('user_id', '=', $id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            // Kullanıcı istatistiklerini hesapla
            $lastLoginLog = UserLog::query()->where('user_id', '=', $id)
                ->where('category', '=', 'auth')
                ->where('message', 'LIKE', '%login%')
                ->orderBy('created_at', 'desc')
                ->first();

            $userStats = [
                'total_logs' => UserLog::query()->where('user_id', '=', $id)->count(),
                'security_events' => UserLog::query()->where('user_id', '=', $id)
                    ->where('category', '=', 'security')
                    ->count(),
                'login_count' => UserLog::query()->where('user_id', '=', $id)
                    ->where('category', '=', 'auth')
                    ->where('message', 'LIKE', '%login%')
                    ->count(),
                'last_login' => $lastLoginLog ? ($lastLoginLog['created_at'] ?? null) : null
            ];

            // Son aktiviteler (loglardan çıkarılmış)
            $recentLogs = UserLog::query()->where('user_id', '=', $id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
            $recentActivities = array_map(function($log) {
                return [
                    'message' => $log['message'] ?? '',
                    'created_at' => $log['created_at'] ?? '',
                    'level' => $log['level'] ?? '',
                    'icon' => $this->getActivityIcon($log['category'] ?? ''),
                    'context_summary' => $this->getContextSummary($log['context'] ?? '')
                ];
            }, $recentLogs);
            
            return $this->render('admin/users/show.twig', [
                'title' => 'Kullanıcı Detayları - ' . $user->getAttribute('username'),
                'user' => $user,
                'user_logs' => $userLogs,
                'user_stats'=>$userStats,
                'recent_activities'=>$recentActivities
            ]);
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Kullanıcı detayları yüklenirken hata: ' . $e->getMessage());
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
    }

    /**
     * Kullanıcı düzenleme formu
     */
    public function edit($request)
    {
        $id = $request->param('id');
        
        $user = User::find($id);
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        $roles = [
            'admin' => 'Yönetici',
            'editor' => 'Editör',
            'user' => 'Kullanıcı'
        ];
        return $this->render('admin/users/edit.twig', [
            'title' => 'Kullanıcı Düzenle - ' . $user->getAttribute('username'),
            'user' => $user,
            'roles' => $roles
        ]);
    }

    /**
     * Kullanıcı güncelleme
     */
    public function update($request)
    {
        $id = $request->param('id');
        
        $user = User::find($id);
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        $data = $_POST;
        // Validation
        $errors = [];
        if (empty($data['name'])) $errors[] = 'İsim zorunludur.';
        if (empty($data['username'])) $errors[] = 'Kullanıcı adı zorunludur.';
        if (empty($data['email'])) $errors[] = 'E-posta zorunludur.';
        // Unique kontrolü (kendisi hariç)
        if (User::query()->where('email', '=', $data['email'])->where('id', '!=', $id)->count() > 0) {
            $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
        }
        if (User::query()->where('username', '=', $data['username'])->where('id', '!=', $id)->count() > 0) {
            $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
        }
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->addFlashMessage('error', $error);
            }
            return $this->redirect(RouteHelper::adminRoute('users/' . $id . '/edit'));
        }
        $updateData = [
            'first_name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'] ?? 'user',
            'is_active' => isset($data['is_active']) ? 1 : 0
        ];
        // Şifre varsa güncelle
        if (!empty($data['password'])) {
            $updateData['password'] = $data['password'];
        }
        
        $user->update($updateData);
        $this->addFlashMessage('success', 'Kullanıcı başarıyla güncellendi.');
        return $this->redirect(RouteHelper::adminRoute('users'));
    }

    /**
     * Kullanıcı silme
     */
    public function destroy($request)
    {
        $id = $request->param('id');
        
        $user = User::find($id);
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        // Kendi kendini silemesin
        $currentUser = $this->getCurrentUser();
        if ($currentUser && isset($currentUser['id']) && $currentUser['id'] == $id) {
            $this->addFlashMessage('error', 'Kendi hesabınızı silemezsiniz.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        $user->delete();
        $this->addFlashMessage('success', 'Kullanıcı başarıyla silindi.');
        return $this->redirect(RouteHelper::adminRoute('users'));
    }

    /**
     * Kullanıcı izinleri yönetimi
     */
    public function permissions($request)
    {
        $id = $request->param('id');
        
        $user = User::find($id);
      
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        // Aktif modülleri getir
        // Modüller tablosunu doğrudan sorgula
        $modules = $this->qb->table('modules')
            ->where('enabled', '=', true)
            ->where('installed', '=', true)
            ->orderBy('display_name')
            ->get();
        // Mevcut kullanıcı izinleri
        $userPermissions = $user->getModulePermissions();
        // Kullanılabilir izin türleri
        $availablePermissions = User::getAvailablePermissions();
        return $this->render('admin/users/permissions.twig', [
            'title' => 'Kullanıcı İzinleri - ' . $user->getAttribute('username'),
            'user' => $user,
            'modules' => $modules,
            'user_permissions' => $userPermissions,
            'available_permissions' => $availablePermissions
        ]);
    }

    /**
     * Kullanıcı izinlerini güncelle
     */
    public function updatePermissions($request)
    {
        $id = $request->param('id');
        
        $user = User::find($id);
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        $data = $_POST;
        $permissions = [];
        // POST verilerinden izinleri çıkar
        foreach ($data as $key => $value) {
            if (strpos($key, 'permission_') === 0) {
                // permission_ModuleName_action formatında
                $parts = explode('_', $key);
                if (count($parts) >= 3) {
                    $moduleName = $parts[1];
                    $action = $parts[2];
                    if (!isset($permissions[$moduleName])) {
                        $permissions[$moduleName] = [
                            'create' => false,
                            'read' => false,
                            'update' => false,
                            'delete' => false
                        ];
                    }
                    $permissions[$moduleName][$action] = true;
                }
            }
        }
        $user->setModulePermissions($permissions);
        $this->addFlashMessage('success', 'Kullanıcı izinleri başarıyla güncellendi.');
        return $this->redirect(RouteHelper::adminRoute('users/' . $id . '/permissions'));
    }

    /**
     * Aktivite ikonu getir
     */
    private function getActivityIcon($category)
    {
        $icons = [
            'auth' => 'sign-in-alt',
            'user' => 'user',
            'crud' => 'edit',
            'security' => 'shield-alt',
            'system' => 'cog',
            'api' => 'code'
        ];
        
        return $icons[$category] ?? 'circle';
    }
    
    /**
     * Context özetini getir
     */
    private function getContextSummary($context)
    {
        if (!$context) return '';
        
        $decoded = is_string($context) ? json_decode($context, true) : $context;
        if (!$decoded) return '';
        
        $summary = [];
        if (isset($decoded['ip_address'])) {
            $summary[] = "IP: " . $decoded['ip_address'];
        }
        if (isset($decoded['user_agent'])) {
            $agent = substr($decoded['user_agent'], 0, 50);
            $summary[] = "Agent: " . $agent . "...";
        }
        if (isset($decoded['action'])) {
            $summary[] = "Action: " . $decoded['action'];
        }
        
        return implode(' | ', $summary);
    }

    /**
     * Kullanıcı durumunu değiştir (aktif/pasif)
     */
    public function toggleStatus($request)
    {
        $id = $request->param('id');
        
        try {
            $user = User::find($id);
            
            if (!$user) {
                $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
                return $this->redirect(RouteHelper::adminRoute('users'));
            }
            
            // Kendi kendini deaktive etmesin
            $currentUser = $this->getCurrentUser();
            if ($currentUser && isset($currentUser['id']) && $currentUser['id'] == $id) {
                $this->addFlashMessage('error', 'Kendi hesabınızın durumunu değiştiremezsiniz.');
                return $this->redirect(RouteHelper::adminRoute('users'));
            }
            
            $user->is_active = !$user->getAttribute('is_active');
            $user->save();
            
            $status = $user->getAttribute('is_active') ? 'aktif' : 'pasif';
            $this->addFlashMessage('success', "Kullanıcı durumu {$status} olarak güncellendi.");
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Durum değiştirilirken hata: ' . $e->getMessage());
        }

        return $this->redirect(RouteHelper::adminRoute('users'));
    }

    /**
     * Mevcut kullanıcı ID'sini al
     */
    private function getCurrentUserId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }
}
