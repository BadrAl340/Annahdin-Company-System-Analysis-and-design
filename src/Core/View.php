<?php
// src/Core/View.php - عارض قوالب PHP مع حماية XSS وتوجيه الروابط

namespace App\Core;

class View
{
    /** @var string */
    private static $baseUrl = '';

    /** @var string */
    private static $viewsDir = '';

    public static function init(string $viewsDir, string $baseUrl = ''): void
    {
        self::$viewsDir = rtrim($viewsDir, '/\\');
        if ($baseUrl !== '') {
            self::$baseUrl = rtrim($baseUrl, '/');
        } else {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            self::$baseUrl = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
        }
    }

    public static function url(string $path = '/'): string
    {
        $clean = '/' . ltrim($path, '/');
        return self::$baseUrl . ($clean === '/' ? '/' : $clean);
    }

    public static function render(string $template, array $data = [], string $layout = 'main'): void
    {
        $viewFile = self::$viewsDir . '/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("القالب غير موجود: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $layoutFile = self::$viewsDir . '/layout/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }
        require $layoutFile;
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . self::url($path));
        exit;
    }
}

