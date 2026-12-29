<?php
// config/autoload.php - محمل تلقائي نقي بـ PHP بدون Composer

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// تحميل ملفات التجميع (Entities / Repositories) لضمان وجود كل الأصناف المجمعة في ملفات مترابطة
$groupedFiles = [
    __DIR__ . '/../config/database.php',
    __DIR__ . '/../src/Core/Exceptions.php',
    __DIR__ . '/../src/Core/helpers.php',
    __DIR__ . '/../src/Domain/Enums.php',
    __DIR__ . '/../src/Domain/Entities/Parties.php',
    __DIR__ . '/../src/Domain/Entities/Sales.php',
    __DIR__ . '/../src/Domain/Entities/Operations.php',
    __DIR__ . '/../src/Domain/Entities/Finance.php',
    __DIR__ . '/../src/Domain/Entities/Supply.php',
    __DIR__ . '/../src/Domain/Entities/Security.php',
    __DIR__ . '/../src/Domain/Services/BatchSelectionStrategy.php',
    __DIR__ . '/../src/Domain/Services/HqIntegrationPort.php',
    __DIR__ . '/../src/Domain/Security/PasswordEncoder.php',
    __DIR__ . '/../src/Repositories/SecurityRepositories.php',
    __DIR__ . '/../src/Repositories/SalesRepositories.php',
    __DIR__ . '/../src/Repositories/OperationsRepositories.php',
];

foreach ($groupedFiles as $gf) {
    if (is_file($gf)) {
        require_once $gf;
    }
}
