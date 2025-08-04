<?php

namespace Controllers;

use Models\User;
use Models\UserLog;
use Core\Helpers\RouteHelper;
use Core\Helpers\FileUploadHelper;
use Core\Logger\Logger;

class ProfileController extends BaseController
{
    private $logger;
    private $fileUploader;

    public function __construct()
    {
        parent::__construct();
        $this->logger = Logger::getInstance();
        $this->fileUploader = new FileUploadHelper();
    }

    /**
     * Profil sayfası
     */
    public function index($request)
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bilgileri alınamadı.');
            return $this->redirect('/login');
        }
        
        // Kullanıcı nesnesini veritabanından al
        $userModel = User::find($user['id']);
        
        // Kullanıcının son logları
        $userLogs = UserLog::where('user_id', $user['id'])
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
        
        // Kullanıcı istatistikleri
        $stats = [
            'total_logs' => UserLog::where('user_id', $user['id'])->count(),
            'login_count' => UserLog::where('user_id', $user['id'])
                ->where('category', 'auth')
                ->where('message', 'LIKE', '%login%')
                ->count(),
            'last_login' => UserLog::where('user_id', $user['id'])
                ->where('category', 'auth')
                ->where('message', 'LIKE', '%login%')
                ->orderBy('created_at', 'desc')
                ->first()?->created_at ?? null,
            'security_events' => UserLog::where('user_id', $user['id'])
                ->where('category', 'security')
                ->count()
        ];
        
        return $this->render('profile/index.twig', [
            'title' => 'Profilim',
            'user' => $userModel,
            'user_logs' => $userLogs,
            'stats' => $stats
        ]);
    }

    /**
     * Profil düzenleme sayfası
     */
    public function edit($request)
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bilgileri alınamadı.');
            return $this->redirect('/login');
        }
        
        $userModel = User::find($user['id']);
        
        return $this->render('profile/edit.twig', [
            'title' => 'Profili Düzenle',
            'user' => $userModel
        ]);
    }

    /**
     * Profil güncelleme
     */
    public function update($request)
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bilgileri alınamadı.');
            return $this->redirect('/login');
        }
        
        try {
            $userModel = User::find($user['id']);
            $data = $_POST;
            
            // Validation
            $errors = [];
            if (empty($data['name'])) $errors[] = 'İsim zorunludur.';
            if (empty($data['email'])) $errors[] = 'E-posta zorunludur.';
            
            // Email unique kontrolü (kendisi hariç)
            if (User::where('email', $data['email'])->where('id', '!=', $user['id'])->exists()) {
                $errors[] = 'Bu e-posta adresi zaten kullanılıyor.';
            }
            
            // Username unique kontrolü (varsa)
            if (!empty($data['username']) && User::where('username', $data['username'])->where('id', '!=', $user['id'])->exists()) {
                $errors[] = 'Bu kullanıcı adı zaten kullanılıyor.';
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlashMessage('error', $error);
                }
                return $this->redirect('/profile/edit');
            }
            
            // Profil bilgilerini güncelle
            $updateData = [
                'name' => $data['name'],
                'email' => $data['email']
            ];
            
            if (!empty($data['username'])) {
                $updateData['username'] = $data['username'];
            }
            
            // Şifre değişikliği varsa
            if (!empty($data['new_password'])) {
                // Mevcut şifre kontrolü
                if (empty($data['current_password']) || !$userModel->verifyPassword($data['current_password'])) {
                    $this->addFlashMessage('error', 'Mevcut şifreniz yanlış.');
                    return $this->redirect('/profile/edit');
                }
                
                // Şifre onayı kontrolü
                if ($data['new_password'] !== $data['confirm_password']) {
                    $this->addFlashMessage('error', 'Yeni şifreler eşleşmiyor.');
                    return $this->redirect('/profile/edit');
                }
                
                $updateData['password'] = $data['new_password'];
                
                // Şifre değişikliği logu
                $this->logger->user('Password changed', $user['id'], [
                    'action' => 'password_change',
                    'user_id' => $user['id']
                ]);
            }
            
            $userModel->update($updateData);
            
            // CRUD logu
            $this->logger->crud('UPDATE', 'users', $user['id'], [
                'updated_fields' => array_keys($updateData),
                'user_id' => $user['id']
            ]);
            
            $this->addFlashMessage('success', 'Profil bilgileriniz başarıyla güncellendi.');
            return $this->redirect('/profile');
            
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Profil güncellenirken hata: ' . $e->getMessage());
            return $this->redirect('/profile/edit');
        }
    }

    /**
     * Profil fotoğrafı yükleme
     */
    public function uploadPhoto($request)
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Kullanıcı bilgileri alınamadı.']);
        }
        
        try {
            if (!isset($_FILES['profile_photo'])) {
                return $this->json(['success' => false, 'message' => 'Dosya seçilmedi.']);
            }
            
            $file = $_FILES['profile_photo'];
            $result = $this->fileUploader->uploadProfilePhoto($file, $user['id']);
            
            if (!$result['success']) {
                return $this->json(['success' => false, 'message' => $result['error']]);
            }
            
            // Kullanıcı modelini güncelle
            
            $userModel = User::find($user['id']);

            $userModel->update([
                'profile_photo' => $result['filename'],
                'profile_photo_thumb' => $result['filename']
            ]);
            
            // Log kaydı
            $this->logger->user('Profile photo updated', $user['id'], [
                'action' => 'profile_photo_upload',
                'filename' => $result['filename'],
                'user_id' => $user['id']
            ]);
            
            return $this->json([
                'success' => true,
                'message' => 'Profil fotoğrafı başarıyla güncellendi.',
                'photo_url' => $result['main_file'],
                'thumb_url' => $result['thumb_file']
            ]);
            
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'message' => 'Dosya yüklenirken hata: ' . $e->getMessage()]);
        }
    }

    /**
     * Profil fotoğrafını sil
     */
    public function deletePhoto($request)
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Kullanıcı bilgileri alınamadı.']);
        }
        
        try {
            $userModel = User::find($user['id']);
            
            // Eski fotoğrafları sil
            if ($userModel->getAttribute('profile_photo')) {
                $this->fileUploader->deleteFile($userModel->getAttribute('profile_photo'));
            }
            if ($userModel->getAttribute('profile_photo_thumb')) {
                $this->fileUploader->deleteFile($userModel->getAttribute('profile_photo_thumb'));
            }
            
            // Database'den kaldır
            $userModel->update([
                'profile_photo' => null,
                'profile_photo_thumb' => null
            ]);
            
            // Log kaydı
            $this->logger->user('Profile photo deleted', $user['id'], [
                'action' => 'profile_photo_delete',
                'user_id' => $user['id']
            ]);
            
            return $this->json([
                'success' => true,
                'message' => 'Profil fotoğrafı başarıyla silindi.'
            ]);
            
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'message' => 'Fotoğraf silinirken hata: ' . $e->getMessage()]);
        }
    }

    /**
     * Kullanıcının kendi logları
     */
    public function logs($request)
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bilgileri alınamadı.');
            return $this->redirect('/login');
        }
        
        // Filtreleme parametreleri
        $search = $_GET['search'] ?? '';
        $level = $_GET['level'] ?? '';
        $category = $_GET['category'] ?? '';
        $date_from = $_GET['date_from'] ?? '';
        $date_to = $_GET['date_to'] ?? '';
        $per_page = $_GET['per_page'] ?? 50;
        
        // Query builder
        $query = UserLog::where('user_id', $user['id']);
        
        // Filtreleri uygula
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('message', 'LIKE', "%{$search}%")
                  ->orWhere('ip_address', 'LIKE', "%{$search}%");
            });
        }
        
        if ($level) {
            $query->where('level', $level);
        }
        
        if ($category) {
            $query->where('category', $category);
        }
        
        if ($date_from) {
            $query->where('created_at', '>=', $date_from . ' 00:00:00');
        }
        
        if ($date_to) {
            $query->where('created_at', '<=', $date_to . ' 23:59:59');
        }
        
        // Sayfalama için toplam kayıt
        $total = $query->count();
        $page = $_GET['page'] ?? 1;
        $offset = ($page - 1) * $per_page;
        
        // Sonuçları al
        $logs = $query->orderBy('created_at', 'desc')
            ->offset($offset)
            ->limit($per_page)
            ->get();
        
        // Sayfalama bilgileri
        $pagination = [
            'current_page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'last_page' => ceil($total / $per_page),
            'from' => $offset + 1,
            'to' => min($offset + $per_page, $total)
        ];
        
        return $this->render('profile/logs.twig', [
            'title' => 'Aktivite Loglarım',
            'logs' => $logs,
            'pagination' => $pagination,
            'filters' => [
                'search' => $search,
                'level' => $level,
                'category' => $category,
                'date_from' => $date_from,
                'date_to' => $date_to,
                'per_page' => $per_page
            ]
        ]);
    }
}
