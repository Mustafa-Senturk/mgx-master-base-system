<?php

namespace Controllers;

use Models\UserLog;
use Models\User;
use Core\Helpers\RouteHelper;
use Core\Logger\Logger;

class LogController extends BaseController
{
    private $logger;

    public function __construct()
    {
        parent::__construct();
        $this->logger = Logger::getInstance();
    }

    // Sistem loglarının ana sayfası
    public function index($request)
    {
        // Session debug için
        $this->logger->debug('LogController index called', [
            'session_status' => session_status(),
            'session_id' => session_id(),
            'authenticated' => $_SESSION['authenticated'] ?? false,
            'user_id' => $_SESSION['user_id'] ?? null,
            'user_name' => $_SESSION['user_name'] ?? null
        ]);

        $search = $_GET['search'] ?? '';
        $level = $_GET['level'] ?? '';
        $category = $_GET['category'] ?? '';
        $user_id = $_GET['user_id'] ?? '';
        $date_from = $_GET['date_from'] ?? '';
        $date_to = $_GET['date_to'] ?? '';
        $per_page = $_GET['per_page'] ?? 50;
        $page = $_GET['page'] ?? 1; // Sayfa numarası ekle

        $query = UserLog::query();
        if (!empty($search)) {
            $query->where('message', 'LIKE', "%{$search}%");
        }
        if (!empty($level)) {
            $query->where('level', '=', $level);
        }
        if (!empty($category)) {
            $query->where('category', '=', $category);
        }
        if (!empty($user_id)) {
            $query->where('user_id', '=', $user_id);
        }
        if (!empty($date_from)) {
            $query->where('created_at', '>=', $date_from . ' 00:00:00');
        }
        if (!empty($date_to)) {
            $query->where('created_at', '<=', $date_to . ' 23:59:59');
        }
        
        // Paginate metodunu kullan
        $paginatedLogs = $query->orderBy('created_at', 'desc')->paginate($per_page, $page);

        $stats = [
            'total' => UserLog::query()->count(),
            'today' => UserLog::query()
                ->where('created_at', '>=', date('Y-m-d') . ' 00:00:00')
                ->where('created_at', '<=', date('Y-m-d') . ' 23:59:59')
                ->count(),
            'by_level' => array_reduce(
                UserLog::query()->select(['level', 'COUNT(*) as count'])->groupBy('level')->get(),
                function($carry, $item) {
                    $carry[$item['level']] = $item['count'];
                    return $carry;
                },
                []
            ),
            'by_category' => array_reduce(
                UserLog::query()->select(['category', 'COUNT(*) as count'])->groupBy('category')->get(),
                function($carry, $item) {
                    $carry[$item['category']] = $item['count'];
                    return $carry;
                },
                []
            ),
        ];

        $users = User::query()->select(['id', 'username', 'first_name', 'last_name'])->orderBy('first_name')->get();

        return $this->render('admin/logs/index.twig', [
            'title' => 'Sistem Logları',
            'logs' => $paginatedLogs['data'], // Paginated data
            'pagination' => $paginatedLogs, // Pagination bilgileri
            'stats' => $stats,
            'users' => $users,
            'filters' => [
                'search' => $search,
                'level' => $level,
                'category' => $category,
                'user_id' => $user_id,
                'date_from' => $date_from,
                'date_to' => $date_to,
                'per_page' => $per_page,
                'page' => $page
            ],
            'admin_prefix' => RouteHelper::getAdminPrefix()
        ]);
    }

    // Belirli bir kullanıcının logları
    public function userLogs($request)
    {
        $userId = $request->param('id');
        $user = User::find($userId);
        if (!$user) {
            $this->addFlashMessage('error', 'Kullanıcı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('users'));
        }
        
        $search = $_GET['search'] ?? '';
        $level = $_GET['level'] ?? '';
        $category = $_GET['category'] ?? '';
        $date_from = $_GET['date_from'] ?? '';
        $date_to = $_GET['date_to'] ?? '';
        $per_page = $_GET['per_page'] ?? 100;
        $page = $_GET['page'] ?? 1;
        
        $query = UserLog::query()->where('user_id', '=', $userId);
        if (!empty($search)) {
            $query->where('message', 'LIKE', "%{$search}%");
        }
        if (!empty($level)) {
            $query->where('level', '=', $level);
        }
        if (!empty($category)) {
            $query->where('category', '=', $category);
        }
        if (!empty($date_from)) {
            $query->where('created_at', '>=', $date_from . ' 00:00:00');
        }
        if (!empty($date_to)) {
            $query->where('created_at', '<=', $date_to . ' 23:59:59');
        }
        
        $paginatedLogs = $query->orderBy('created_at', 'desc')->paginate($per_page, $page);
        
        $userStats = [
            'total' => UserLog::query()->where('user_id', '=', $userId)->count(),
            'today' => UserLog::query()
                ->where('user_id', '=', $userId)
                ->where('created_at', '>=', date('Y-m-d') . ' 00:00:00')
                ->where('created_at', '<=', date('Y-m-d') . ' 23:59:59')
                ->count(),
            'by_level' => array_reduce(
                UserLog::query()->where('user_id', '=', $userId)
                    ->select(['level', 'COUNT(*) as count'])
                    ->groupBy('level')
                    ->get(),
                function($carry, $item) {
                    $carry[$item['level']] = $item['count'];
                    return $carry;
                },
                []
            ),
            'by_category' => array_reduce(
                UserLog::query()->where('user_id', '=', $userId)
                    ->select(['category', 'COUNT(*) as count'])
                    ->groupBy('category')
                    ->get(),
                function($carry, $item) {
                    $carry[$item['category']] = $item['count'];
                    return $carry;
                },
                []
            ),
        ];
        
        return $this->render('admin/logs/user.twig', [
            'title' => $user->getFullName() . ' - Kullanıcı Logları',
            'user' => $user,
            'logs' => $paginatedLogs['data'],
            'pagination' => $paginatedLogs,
            'stats' => $userStats,
            'filters' => [
                'search' => $search,
                'level' => $level,
                'category' => $category,
                'date_from' => $date_from,
                'date_to' => $date_to,
                'per_page' => $per_page,
                'page' => $page
            ],
            'admin_prefix' => RouteHelper::getAdminPrefix()
        ]);
    }

    // Log detayları
    public function show($request)
    {
        $id = $request->param('id');
        $log = UserLog::find($id);
        if (!$log) {
            $this->addFlashMessage('error', 'Log kaydı bulunamadı.');
            return $this->redirect(RouteHelper::adminRoute('logs'));
        }
        
        // User bilgisini UserLog'un getUser() metodundan al
        $user = $log->getUser();
        
        return $this->render('admin/logs/show.twig', [
            'title' => 'Log Detayı',
            'log' => $log,
            'user' => $user, // Bu artık array olarak gelecek
            'admin_prefix' => RouteHelper::getAdminPrefix()
        ]);
    }

    // Güvenlik logları
    public function security($request)
    {
        $search = $_GET['search'] ?? '';
        $level = $_GET['level'] ?? '';
        $date_from = $_GET['date_from'] ?? '';
        $date_to = $_GET['date_to'] ?? '';
        $per_page = $_GET['per_page'] ?? 50;
        $page = $_GET['page'] ?? 1;
        
        $query = UserLog::query()->where('category', '=', 'security');
        if (!empty($search)) {
            $query->where('message', 'LIKE', "%{$search}%");
        }
        if (!empty($level)) {
            $query->where('level', '=', $level);
        }
        if (!empty($date_from)) {
            $query->where('created_at', '>=', $date_from . ' 00:00:00');
        }
        if (!empty($date_to)) {
            $query->where('created_at', '<=', $date_to . ' 23:59:59');
        }
        
        $paginatedLogs = $query->orderBy('created_at', 'desc')->paginate($per_page, $page);
        
        $securityStats = [
            'total' => UserLog::query()->where('category', '=', 'security')->count(),
            'today' => UserLog::query()->where('category', '=', 'security')
                ->where('created_at', '>=', date('Y-m-d') . ' 00:00:00')
                ->where('created_at', '<=', date('Y-m-d') . ' 23:59:59')
                ->count(),
            'critical' => UserLog::query()->where('category', '=', 'security')->where('level', '=', 'critical')->count(),
            'warning' => UserLog::query()->where('category', '=', 'security')->where('level', '=', 'warning')->count(),
        ];
        
        return $this->render('admin/logs/security.twig', [
            'title' => 'Güvenlik Logları',
            'logs' => $paginatedLogs['data'],
            'pagination' => $paginatedLogs,
            'stats' => $securityStats,
            'filters' => [
                'search' => $search,
                'level' => $level,
                'date_from' => $date_from,
                'date_to' => $date_to,
                'per_page' => $per_page,
                'page' => $page
            ],
            'admin_prefix' => RouteHelper::getAdminPrefix()
        ]);
    }

    // Log temizleme
    public function cleanup($request)
    {
        try {
            $days = $_POST['retention_days'] ?? 30;
            $dateLimit = date('Y-m-d H:i:s', strtotime("-{$days} days"));
            $deletedCount = UserLog::query()->where('created_at', '<', $dateLimit)->delete();
            $this->logger->system("Log cleanup performed", Logger::LEVEL_INFO, [
                'retention_days' => $days,
                'deleted_count' => $deletedCount,
                'performed_by' => $this->getCurrentUserId()
            ]);
            $this->addFlashMessage('success', "{$deletedCount} adet log kaydı temizlendi.");
        } catch (\Exception $e) {
            $this->logger->error('Log cleanup failed: ' . $e->getMessage());
            $this->addFlashMessage('error', 'Log temizleme sırasında hata oluştu.');
        }
        return $this->redirect(RouteHelper::adminRoute('logs'));
    }

    // Güvenlik olay çözümle
    public function resolveIncident($request)
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $logId = $data['log_id'] ?? null;
            if (!$logId) {
                return json_encode(['success' => false, 'message' => 'Log ID gerekli']);
            }
            $log = UserLog::find($logId);
            if (!$log) {
                return json_encode(['success' => false, 'message' => 'Log bulunamadı']);
            }
            $context = isset($log->context) ? json_decode($log->context, true) : [];
            $context['resolved'] = true;
            $context['resolved_at'] = date('Y-m-d H:i:s');
            $context['resolved_by'] = $this->getCurrentUserId();
            $log->context = json_encode($context);
            $log->save();
            return json_encode(['success' => true, 'message' => 'Olay çözüldü olarak işaretlendi']);
        } catch (\Exception $e) {
            return json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
        }
    }

    // IP engelle
    public function blockIP($request)
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $ipAddress = $data['ip_address'] ?? null;
            if (!$ipAddress) {
                return json_encode(['success' => false, 'message' => 'IP adresi gerekli']);
            }
            Logger::getInstance()->security("IP address blocked: {$ipAddress}", '', [
                'action' => 'ip_blocked',
                'ip_address' => $ipAddress,
                'blocked_by' => $this->getCurrentUserId(),
                'blocked_at' => date('Y-m-d H:i:s')
            ]);
            return json_encode(['success' => true, 'message' => 'IP adresi engellendi']);
        } catch (\Exception $e) {
            return json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
        }
    }

    // Tehdit raporu export et
    public function exportThreatReport($request)
    {
        try {
            $securityLogs = UserLog::query()
                ->where('category', '=', 'security')
                ->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-30 days')))
                ->orderBy('created_at', 'desc')
                ->get();
            $report = [
                'report_date' => date('Y-m-d H:i:s'),
                'period' => 'Son 30 gün',
                'total_incidents' => count($securityLogs),
                'incidents' => []
            ];
            foreach ($securityLogs as $log) {
                $context = isset($log['context']) ? json_decode($log['context'], true) : [];
                $report['incidents'][] = [
                    'date' => $log['created_at'],
                    'level' => $log['level'],
                    'message' => $log['message'],
                    'ip_address' => $log['ip_address'],
                    'user' => $log['user_id'] ? (($user = User::find($log['user_id'])) ? $user->getFullName() : 'Guest') : 'Guest',
                    'threat_level' => $context['threat_level'] ?? 'unknown',
                    'attack_type' => $context['attack_type'] ?? 'unknown',
                    'resolved' => $context['resolved'] ?? false
                ];
            }
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="threat_report_' . date('Y-m-d') . '.json"');
            echo json_encode($report, JSON_PRETTY_PRINT);
            exit;
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Rapor oluşturulurken hata: ' . $e->getMessage());
            return $this->redirect(RouteHelper::adminRoute('logs/security'));
        }
    }

    // Mevcut kullanıcı ID'sini al
    private function getCurrentUserId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }
}