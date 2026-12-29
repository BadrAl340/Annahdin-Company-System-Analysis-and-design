<?php
// config/config.php - الإعدادات العامة للنظام (بدون أي إطار عمل أو API)

return [
    'app' => [
        'name' => 'نظام إدارة عمليات شركة النهدين لتوزيع الأدوية',
        'short_name' => 'النهدين للأدوية',
        'version' => '1.0.0',
        'timezone' => 'Asia/Riyadh',
        'debug' => true,
        'base_url' => '', // اتركه فارغاً للتشغيل عبر php -S أو ضع المسار مثل /alnahdain-pharma/public
        'upload_dir' => __DIR__ . '/../public/uploads',
        'max_upload_bytes' => 5 * 1024 * 1024, // 5MB
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_NAME') ?: 'alnahdain_pharma',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'session_name' => 'ALNAHDAIN_SESS',
        'session_timeout_seconds' => 1800, // 30 دقيقة (NFR-006)
        'max_failed_attempts' => 5,
        'lockout_minutes' => 15,
        'password_min_length' => 8,
        'password_require_mixed_case' => true,
        'password_require_digit' => true,
    ],
    // القيم الافتراضية للنقاط المفتوحة (يمكن تعديلها من شاشة إعدادات النظام - NFR-047)
    'policies' => [
        'free_goods_rate' => 0.30,            // 30% لكل صنف (BR-018/019)
        'free_goods_rounding' => 'FLOOR',     // OPEN-01: NEAREST | FLOOR | CEILING | BY_PACK
        'doctor_bonus_rate' => 0.10,          // 10% للدكتور (BR-014)
        'bonus_base' => 'BEFORE_DISCOUNT',    // OPEN-02: BEFORE_DISCOUNT | AFTER_DISCOUNT
        'custody_deadline_days' => 2,         // مهلة اليومين (BR-028)
        'custody_deadline_mode' => 'CALENDAR',// OPEN-07: CALENDAR | WORKING
        'batch_strategy' => 'FEFO',           // OPEN-11: FEFO | FIFO
        'near_expiry_days' => 90,             // تنبيه قرب انتهاء الصلاحية (FR-096)
        'allow_excess_payment_credit' => true,// OPEN-14
        'adjust_bonus_on_return' => true,     // OPEN-20
    ],
];
