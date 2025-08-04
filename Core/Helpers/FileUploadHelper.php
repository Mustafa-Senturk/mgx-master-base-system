<?php

namespace Core\Helpers;

use Exception;

class FileUploadHelper
{
    // Desteklenen dosya türleri
    const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    const ALLOWED_DOCUMENT_TYPES = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    
    // Maksimum dosya boyutları (bytes)
    const MAX_IMAGE_SIZE = 5 * 1024 * 1024; // 5MB
    const MAX_DOCUMENT_SIZE = 10 * 1024 * 1024; // 10MB
    
    // Resim boyutları
    const PROFILE_IMAGE_SIZE = [300, 300];
    const PROFILE_THUMB_SIZE = [100, 100];
    const GENERAL_IMAGE_SIZE = [800, 600];
    const GENERAL_THUMB_SIZE = [200, 150];
    
    private $uploadPath;
    private $publicPath;
    
    public function __construct()
    {
        $this->uploadPath = __DIR__ . '/../../uploads/';
        $this->publicPath = '/uploads/';
        
        // Upload klasörünü oluştur
        $this->createDirectories();
    }
    
    /**
     * Gerekli klasörleri oluştur
     */
    private function createDirectories()
    {
        $directories = [
            $this->uploadPath,
            $this->uploadPath . 'avatars/',
            $this->uploadPath . 'avatars/thumbs/',
            $this->uploadPath . 'images/',
            $this->uploadPath . 'images/thumbs/',
            $this->uploadPath . 'blog/',
            $this->uploadPath . 'blog/thumbs/',
            $this->uploadPath . 'documents/',
            $this->uploadPath . 'temp/'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }
    
    /**
     * Profil fotoğrafı yükle
     */
    public function uploadProfilePhoto($file, $userId)
    {
        try {
            // Dosya kontrolü
            if (!$this->validateImageFile($file)) {
                throw new Exception('Geçersiz dosya formatı veya boyutu.');
            }
            
            // Eski profil fotoğraflarını sil
            $this->deleteOldProfilePhotos($userId);
            
            // Dosya adı oluştur
            $filename = 'profile_' . $userId . '_' . time();
            $extension = '.webp'; // Her zaman WebP formatında kaydet
            
            // Ana dosyayı kaydet ve WebP'ye convert et
            $mainFile = $this->uploadPath . 'avatars/' . $filename . $extension;
            $this->resizeAndConvertToWebP($file['tmp_name'], $mainFile, self::PROFILE_IMAGE_SIZE);
            
            // Thumbnail oluştur
            $thumbFile = $this->uploadPath . 'avatars/thumbs/' . $filename  . $extension;
            $this->resizeAndConvertToWebP($file['tmp_name'], $thumbFile, self::PROFILE_THUMB_SIZE);
            
            return [
                'success' => true,
                'main_file' => $this->publicPath . 'avatars/' . $filename . $extension,
                'thumb_file' => $this->publicPath . 'avatars/thumbs/' . $filename . $extension,
                'filename' => $filename . $extension
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Blog resmi yükleme
     */
    public function uploadBlogImage($file)
    {
        try {
            if (!$this->validateImageFile($file)) {
                throw new Exception('Geçersiz dosya formatı veya boyutu.');
            }
            
            $filename = 'blog_' . time() . '_' . uniqid();
            $extension = '.webp';
            
            // Ana dosyayı kaydet - Blog klasörüne
            $mainFile = $this->uploadPath . 'blog/' . $filename . $extension;
            $this->resizeAndConvertToWebP($file['tmp_name'], $mainFile, [1200, 800]); // Blog için büyük boyut
            
            // Thumbnail oluştur - Blog thumbs klasörüne
            $thumbFile = $this->uploadPath . 'blog/thumbs/' . $filename  . $extension;
            $this->resizeAndConvertToWebP($file['tmp_name'], $thumbFile, [400, 300]); // Blog thumb
            
            return [
                'success' => true,
                'path' => $this->publicPath . 'blog/' . $filename . $extension,
                'thumb' => $this->publicPath . 'blog/thumbs/' . $filename  . $extension,
                'original_name' => $file['name'],
                'size' => $file['size']
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }    /**
     * Blog galeri resimleri yükleme (çoklu)
     */
    public function uploadBlogGalleryImages($files)
    {
        $results = [];
        
        if (!is_array($files['tmp_name'])) {
            return [
                'success' => false,
                'error' => 'Geçersiz dosya formatı'
            ];
        }
        
        for ($i = 0; $i < count($files['tmp_name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $file = [
                    'tmp_name' => $files['tmp_name'][$i],
                    'name' => $files['name'][$i],
                    'size' => $files['size'][$i],
                    'type' => $files['type'][$i]
                ];
                
                try {
                    if (!$this->validateImageFile($file)) {
                        continue; // Geçersiz dosyaları atla
                    }
                    
                    $filename = 'blog_gallery_' . time() . '_' . $i . '_' . uniqid();
                    $extension = '.webp';
                    
                    // Ana dosyayı kaydet
                    $mainFile = $this->uploadPath . 'blog/' . $filename . $extension;
                    $this->resizeAndConvertToWebP($file['tmp_name'], $mainFile, [1200, 800]);
                    
                    // Thumbnail oluştur
                    $thumbFile = $this->uploadPath . 'blog/thumbs/' . $filename . $extension;
                    $this->resizeAndConvertToWebP($file['tmp_name'], $thumbFile, [400, 300]);
                    
                    $results[] = [
                        'path' => $this->publicPath . 'blog/' . $filename . $extension,
                        'thumb' => $this->publicPath . 'blog/thumbs/' . $filename . $extension,
                        'original_name' => $file['name'],
                        'size' => $file['size']
                    ];
                    
                } catch (Exception $e) {
                    error_log('Blog galeri resmi yükleme hatası: ' . $e->getMessage());
                    continue; // Hatalı dosyaları atla
                }
            }
        }
        
        return [
            'success' => true,
            'images' => $results
        ];
    }

    /**
     * Genel resim yükleme
     */
    public function uploadImage($file, $prefix = 'img')
    {
        try {
            if (!$this->validateImageFile($file)) {
                throw new Exception('Geçersiz dosya formatı veya boyutu.');
            }
            
            $filename = $prefix . '_' . time() . '_' . uniqid();
            $extension = '.webp';
            
            // Ana dosyayı kaydet
            $mainFile = $this->uploadPath . 'images/' . $filename . $extension;
            $this->resizeAndConvertToWebP($file['tmp_name'], $mainFile, self::GENERAL_IMAGE_SIZE);
            
            // Thumbnail oluştur
            $thumbFile = $this->uploadPath . 'images/thumbs/' . $filename  . $extension;
            $this->resizeAndConvertToWebP($file['tmp_name'], $thumbFile, self::GENERAL_THUMB_SIZE);
            
            return [
                'success' => true,
                'main_file' => $this->publicPath . 'images/' . $filename . $extension,
                'thumb_file' => $this->publicPath . 'images/thumbs/' . $filename  . $extension,
                'filename' => $filename . $extension
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Dokuman yükleme
     */
    public function uploadDocument($file, $prefix = 'doc')
    {
        try {
            if (!$this->validateDocumentFile($file)) {
                throw new Exception('Geçersiz dosya formatı veya boyutu.');
            }
            
            $extension = $this->getFileExtension($file['name']);
            $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $extension;
            
            $targetPath = $this->uploadPath . 'documents/' . $filename;
            
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new Exception('Dosya yüklenemedi.');
            }
            
            return [
                'success' => true,
                'file_path' => $this->publicPath . 'documents/' . $filename,
                'filename' => $filename
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Resim dosyası validasyonu
     */
    private function validateImageFile($file)
    {
        // Dosya var mı kontrol et
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        // Dosya tipi kontrolü
        $fileType = mime_content_type($file['tmp_name']);
        if (!in_array($fileType, self::ALLOWED_IMAGE_TYPES)) {
            return false;
        }
        
        // Dosya boyutu kontrolü
        if ($file['size'] > self::MAX_IMAGE_SIZE) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Dokuman dosyası validasyonu
     */
    private function validateDocumentFile($file)
    {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        $fileType = mime_content_type($file['tmp_name']);
        if (!in_array($fileType, self::ALLOWED_DOCUMENT_TYPES)) {
            return false;
        }
        
        if ($file['size'] > self::MAX_DOCUMENT_SIZE) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Resmi yeniden boyutlandır ve WebP formatına convert et
     */
    private function resizeAndConvertToWebP($sourcePath, $targetPath, $dimensions)
    {
        list($targetWidth, $targetHeight) = $dimensions;
        
        // Kaynak resim bilgilerini al
        $imageInfo = getimagesize($sourcePath);
        $sourceWidth = $imageInfo[0];
        $sourceHeight = $imageInfo[1];
        $sourceType = $imageInfo[2];
        
        // Kaynak resmi yükle
        switch ($sourceType) {
            case IMAGETYPE_JPEG:
                $sourceImage = imagecreatefromjpeg($sourcePath);
                break;
            case IMAGETYPE_PNG:
                $sourceImage = imagecreatefrompng($sourcePath);
                break;
            case IMAGETYPE_GIF:
                $sourceImage = imagecreatefromgif($sourcePath);
                break;
            case IMAGETYPE_WEBP:
                $sourceImage = imagecreatefromwebp($sourcePath);
                break;
            default:
                throw new Exception('Desteklenmeyen resim formatı.');
        }
        
        // Orantılı boyutlandırma hesapla
        $ratio = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
        $newWidth = intval($sourceWidth * $ratio);
        $newHeight = intval($sourceHeight * $ratio);
        
        // Yeni resim oluştur
        $targetImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Şeffaflık korunması için
        imagealphablending($targetImage, false);
        imagesavealpha($targetImage, true);
        
        // Resmi yeniden boyutlandır
        imagecopyresampled(
            $targetImage, $sourceImage,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $sourceWidth, $sourceHeight
        );
        
        // WebP formatında kaydet
        if (!imagewebp($targetImage, $targetPath, 85)) { // %85 kalite
            throw new Exception('WebP formatında kaydetme başarısız.');
        }
        
        // Belleği temizle
        imagedestroy($sourceImage);
        imagedestroy($targetImage);
    }
    
    /**
     * Eski profil fotoğraflarını sil
     */
    private function deleteOldProfilePhotos($userId)
    {
        $patterns = [
            $this->uploadPath . 'avatars/profile_' . $userId . '_*.webp',
            $this->uploadPath . 'avatars/thumbs/profile_' . $userId . '_*_thumb.webp'
        ];
        
        foreach ($patterns as $pattern) {
            $files = glob($pattern);
            foreach ($files as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }
    
    /**
     * Dosya uzantısını al
     */
    private function getFileExtension($filename)
    {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }
    
    /**
     * Dosyayı sil
     */
    public function deleteFile($filePath)
    {
        $fullPath = __DIR__ . '/../../' . ltrim($filePath, '/');
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }
    
    /**
     * Kullanıcı avatarını al (varsa profil fotoğrafı, yoksa varsayılan)
     */
    public static function getUserAvatar($user, $useThumb = true)
    {
        $field = $useThumb ? 'profile_photo_thumb' : 'profile_photo';
        
        if (isset($user->$field) && !empty($user->$field)) {
            return $user->$field;
        }
        
        // Varsayılan avatar
        return '/assets/images/default-avatar.png';
    }
    
    /**
     * Dosya boyutunu human readable formata çevir
     */
    public static function formatFileSize($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
