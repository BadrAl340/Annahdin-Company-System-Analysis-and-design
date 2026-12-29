<?php
// src/Controllers/BaseController.php

namespace App\Controllers;

use App\Core\ForbiddenException;
use App\Core\Request;
use App\Core\Session;
use App\Core\UnauthorizedException;
use App\Core\View;
use App\Domain\Security\UserPrincipal;
use App\Services\AuthorizationService;
use App\Services\AuthService;
use App\Services\NotificationService;

abstract class BaseController
{
    /** @var array */
    protected $config;
    /** @var AuthService */
    protected $auth;
    /** @var AuthorizationService */
    protected $authz;
    /** @var NotificationService */
    protected $notifications;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->auth = new AuthService($config['security'] ?? []);
        $this->authz = new AuthorizationService();
        $this->notifications = new NotificationService();
    }

    protected function requireAuth(): UserPrincipal
    {
        $user = $this->auth->currentUser();
        if (!$user) {
            throw new UnauthorizedException('يرجى تسجيل الدخول للوصول إلى النظام.');
        }
        return $user;
    }

    protected function requirePermission(string $code): UserPrincipal
    {
        $user = $this->requireAuth();
        if (!$this->authz->hasPermission($user, $code)) {
            throw new ForbiddenException("ليس لديك صلاحية تنفيذ هذه العملية ({$code}).");
        }
        return $user;
    }

    protected function requireAnyPermission(array $codes): UserPrincipal
    {
        $user = $this->requireAuth();
        foreach ($codes as $code) {
            if ($this->authz->hasPermission($user, $code)) {
                return $user;
            }
        }
        throw new ForbiddenException('ليس لديك صلاحية الوصول إلى هذه الصفحة.');
    }

    protected function verifyCsrf(Request $req): void
    {
        $token = $req->post('_csrf_token');
        if (!Session::verifyCsrf($token)) {
            throw new ForbiddenException('انتهت صلاحية رمز الحماية (CSRF). أعد تحديث الصفحة وحاول مجدداً.');
        }
    }

    protected function render(string $template, array $data = [], string $layout = 'main'): void
    {
        $user = $this->auth->currentUser();
        $data['currentUser'] = $user;
        $data['appName'] = $this->config['app']['name'] ?? 'شركة النهدين لتوزيع الأدوية';
        $data['flashes'] = Session::pullFlashes();
        $data['authz'] = $this->authz;
        $data['notifications'] = $user ? $this->notifications->forUser($user, 6) : [];
        View::render($template, $data, $layout);
    }

    protected function redirect(string $path): void
    {
        View::redirect($path);
    }

    protected function flash(string $type, string $msg): void
    {
        Session::flash($type, $msg);
    }

    protected function handleUpload(?array $file, string $subDir = 'proofs'): ?string
    {
        if (!$file || empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'webp'];
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            throw new \App\Core\DomainException('نوع الملف المرفق غير مسموح. المسموح: JPG, PNG, PDF, WEBP.');
        }
        $max = (int)($this->config['app']['max_upload_bytes'] ?? 5242880);
        if ((int)$file['size'] > $max) {
            throw new \App\Core\DomainException('حجم الملف المرفق يتجاوز الحد المسموح (5MB).');
        }
        $dir = rtrim($this->config['app']['upload_dir'], '/\\') . '/' . $subDir;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \App\Core\DomainException('تعذر حفظ الملف المرفق.');
        }
        return 'uploads/' . $subDir . '/' . $name;
    }

    protected function handleMultiUpload(?array $files, string $subDir = 'damaged'): array
    {
        if (!$files || !isset($files['name']) || !is_array($files['name'])) {
            return [];
        }
        $paths = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $single = [
                'name' => $files['name'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'size' => $files['size'][$i],
                'error' => $files['error'][$i],
            ];
            $p = $this->handleUpload($single, $subDir);
            if ($p) {
                $paths[] = $p;
            }
        }
        return $paths;
    }
}
