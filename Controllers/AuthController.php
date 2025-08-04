<?php

namespace Controllers;

use Core\Logger\Logger;
use Models\User;


class AuthController extends BaseController
{
    public $logger;

    public function __construct()
    {
        parent::__construct();
        $this->logger = $this->logger ?? Logger::getInstance();
    }
    public function showLoginForm($request)
    {
        // Eğer kullanıcı zaten giriş yapmışsa admin paneline yönlendir
        if ($this->isAuthenticated()) {
            return $this->redirect('/');
        }

        return $this->render('auth/login.twig', [
            'title' => 'Giriş Yap',
        ]);
    }

    public function login($request)
    {
        $credential = $_POST['credential'] ?? '';
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        $ip = $this->getClientIp();

        try {
            // Log: Giriş denemesi
            $this->logger->auth('Login attempt', null, [
                'credential' => $credential ? substr($credential, 0, 3) . '***' : '',
                'ip' => $ip,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'remember' => $remember
            ]);

            // Validasyon
            if (empty($credential) || empty($password)) {
                $this->logger->security('Login failed - empty credentials', Logger::LEVEL_WARNING, [
                    'ip' => $ip,
                    'credential_provided' => !empty($credential),
                    'password_provided' => !empty($password)
                ]);
                
                $this->addFlashMessage('error', 'Email/Kullanıcı adı ve şifre gereklidir.');
                return $this->redirect('/login');
            }

            // Kullanıcıyı bul (email veya username ile)
            $user = $this->qb->table('users')->where('email', '=', $credential)->orWhere('username', '=', $credential)->first();
            
            if (!$user) {
                $this->logger->security('Login failed - user not found', Logger::LEVEL_WARNING, [
                    'credential' => substr($credential, 0, 3) . '***',
                    'ip' => $ip
                ]);
                
                $this->addFlashMessage('error', 'Geçersiz giriş bilgileri.');
                return $this->redirect('/login');
            }else{
                $passwordHash = $user['password'];
                if (!password_verify($password, $passwordHash)) {
                    // Şifre yanlışsa logla
                    $this->logger->security('Login failed - wrong password', Logger::LEVEL_WARNING,
                        [
                            'user_id' => $user['id'],
                            'user_name' => $user['name'],
                            'ip' => $ip,
                            'credential' => substr($credential, 0, 3) . '***'
                        ]);
                    $this->addFlashMessage('error', 'Geçersiz giriş bilgileri.');
                    return $this->redirect('/login');
                }
            }


            // Kullanıcı aktif mi kontrol et
            if (!$user['is_active']) {
                $this->logger->security('Login failed - inactive user', Logger::LEVEL_WARNING, [
                    'user_id' => $user['id'],
                    'user_name' => $user['username'],
                    'ip' => $ip
                ]);
                
                $this->addFlashMessage('error', 'Hesabınız deaktif durumda. Lütfen yönetici ile iletişime geçin.');
                return $this->redirect('/login');
            }

            // Session başlat ve kullanıcı bilgilerini kaydet
            $this->createUserSession($user, $remember);

            // Başarılı giriş logu
            $this->logger->auth('Login successful', $user['id'], [
                'user_name' => $user['username'],
                'full_name' => ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''),
                'ip' => $ip,
                'remember' => $remember,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);

            $this->addFlashMessage('success', 'Başarıyla giriş yaptınız. Hoş geldiniz ' . ($user['first_name'] ?? $user['username']) . '!');

            // Geri dönülecek sayfa varsa oraya, yoksa anasayfaya yönlendir
            $redirectTo = $_SESSION['intended_url'] ?? $this->admin_prefix;
            unset($_SESSION['intended_url']);
            
            return $this->redirect($redirectTo);

        } catch (\Exception $e) {
            // Hata logu
            $this->logger->error('Login error: ' . $e->getMessage(), [
                'credential' => $credential ? substr($credential, 0, 3) . '***' : '',
                'ip' => $ip,
                'exception' => $e->getTraceAsString()
            ]);
            
            $this->addFlashMessage('error', 'Giriş yapılırken bir hata oluştu.');
            return $this->redirect('/login');
        }
    }

    public function logout($request)
    {
        $userId = $_SESSION['user_id'] ?? null;
        $userName = $_SESSION['user_name'] ?? null;
        $ip = $this->getClientIp();

        // Çıkış logu
        $this->logger->auth('Logout initiated', $userId, [
            'user_name' => $userName,
            'ip' => $ip,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Session'ı temizle
        $this->destroyUserSession();

        // Başarılı çıkış logu
        $this->logger->auth('Logout completed', $userId, [
            'user_name' => $userName,
            'ip' => $ip
        ]);

        $this->addFlashMessage('success', 'Başarıyla çıkış yaptınız.');
        return $this->redirect('/login');
    }

    public function showRegisterForm($request)
    {
        // Eğer kullanıcı zaten giriş yapmışsa admin paneline yönlendir
        if ($this->isAuthenticated()) {
            return $this->redirect('/dashboard');
        }

        return $this->render('auth/register.twig', [
            'title' => 'Kayıt Ol',
        ]);
    }

    public function register($request)
    {
        try {
            $ip = $this->getClientIp();
            
            // POST verilerini al
            $name = $_POST['name'] ?? '';
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';

            // Kayıt denemesi logu
            $this->logger->auth('Registration attempt', null, [
                'email' => $email ? substr($email, 0, 3) . '***' : '',
                'username' => $username ? substr($username, 0, 3) . '***' : '',
                'ip' => $ip
            ]);

            // Basit validasyon
            if (empty($name) || empty($username) || empty($email) || empty($password)) {
                $this->logger->security('Registration failed - incomplete data', Logger::LEVEL_WARNING, [
                    'ip' => $ip,
                    'missing_fields' => [
                        'name' => empty($name),
                        'username' => empty($username), 
                        'email' => empty($email),
                        'password' => empty($password)
                    ]
                ]);
                
                $this->addFlashMessage('error', 'Tüm alanları doldurunuz.');
                return $this->redirect('/register');
            }

            if ($password !== $passwordConfirm) {
                $this->logger->security('Registration failed - password mismatch', Logger::LEVEL_WARNING, [
                    'ip' => $ip,
                    'email' => substr($email, 0, 3) . '***'
                ]);
                
                $this->addFlashMessage('error', 'Şifreler eşleşmiyor.');
                return $this->redirect('/register');
            }

            if (strlen($password) < 6) {
                $this->logger->security('Registration failed - weak password', Logger::LEVEL_WARNING, [
                    'ip' => $ip,
                    'email' => substr($email, 0, 3) . '***',
                    'password_length' => strlen($password)
                ]);
                
                $this->addFlashMessage('error', 'Şifre en az 6 karakter olmalıdır.');
                return $this->redirect('/register');
            }

            // Email ve username kontrolü
            if (User::emailExists($email)) {
                $this->logger->security('Registration failed - duplicate email', Logger::LEVEL_WARNING, [
                    'ip' => $ip,
                    'email' => substr($email, 0, 3) . '***'
                ]);
                
                $this->addFlashMessage('error', 'Bu email adresi zaten kullanılıyor.');
                return $this->redirect('/register');
            }

            if (User::usernameExists($username)) {
                $this->logger->security('Registration failed - duplicate username', Logger::LEVEL_WARNING, [
                    'ip' => $ip,
                    'username' => substr($username, 0, 3) . '***'
                ]);
                
                $this->addFlashMessage('error', 'Bu kullanıcı adı zaten kullanılıyor.');
                return $this->redirect('/register');
            }

            // Kullanıcı oluştur
            $userId = User::createUser([
                'first_name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'is_active' => 1
            ]);

            // Başarılı kayıt logu
            $this->logger->auth('Registration successful', $userId, [
                'user_name' => $name,
                'email' => $email,
                'username' => $username,
                'ip' => $ip
            ]);

            $this->addFlashMessage('success', 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.');
            return $this->redirect('/login');

        } catch (\Exception $e) {
            // Hata logu
            $this->logger->error('Registration error: ' . $e->getMessage(), [
                'email' => $email ?? '',
                'ip' => $ip,
                'exception' => $e->getTraceAsString()
            ]);
            
            $this->addFlashMessage('error', 'Kayıt olurken bir hata oluştu.');
            return $this->redirect('/register');
        }
    }

    // Instance metodlar - BaseController'dan miras
    private function isAuthenticated()
    {
        return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
    }

    // Session yönetimi
    private function createUserSession($user, $remember = false)
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '');
        $_SESSION['user_email'] = $user['email'] ?? '';
        $_SESSION['user_username'] = $user['username'] ?? '';
        $_SESSION['authenticated'] = true;
        $_SESSION['login_time'] = time();

        // "Beni Hatırla" özelliği için cookie
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true); // 30 gün
            // Gerçek uygulamada bu token veritabanında saklanmalı
        }
    }

    private function destroyUserSession()
    {
        // Session değişkenlerini temizle
        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
        unset($_SESSION['user_email']);
        unset($_SESSION['user_username']);
        unset($_SESSION['authenticated']);
        unset($_SESSION['login_time']);

        // Remember me cookie'sini sil
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
        }

        // Session'ı yok et
        session_destroy();
        session_start(); // Flash mesajlar için yeniden başlat
    }

    // Static metodlar - BaseController ile çakışmaması için farklı isimler
    public static function getUser()
    {
        if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'username' => $_SESSION['user_username']
            ];
        }
        return null;
    }

    public static function checkIsLoggedIn()
    {
        return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
    }

    private function getClientIp(): string
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
                   'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}
