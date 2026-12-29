<?php
// src/Core/helpers.php - دوال مساعدة عامة لقوالب العرض (حماية XSS والروابط و CSRF والتنسيق)

use App\Core\Session;
use App\Core\View;

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        return View::url($path);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Session::csrfToken()) . '">';
    }
}

if (!function_exists('money')) {
    function money($amount): string
    {
        return number_format((float)$amount, 2, '.', ',');
    }
}

if (!function_exists('qty')) {
    function qty($amount): string
    {
        $n = (float)$amount;
        return floor($n) == $n ? number_format($n, 0, '.', ',') : number_format($n, 2, '.', ',');
    }
}
