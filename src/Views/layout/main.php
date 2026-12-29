<?php
// src/Views/layout/main.php
$currentPath = (new \App\Core\Request())->path();
$isActive = function (string $prefix) use ($currentPath): string {
    if ($prefix === '/') {
        return $currentPath === '/' ? 'active' : '';
    }
    return strpos($currentPath, $prefix) === 0 ? 'active' : '';
};
$can = function (string $perm) use ($authz, $currentUser): bool {
    return $currentUser && $authz->hasPermission($currentUser, $perm);
};
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? $appName) ?> | النهدين</title>
  <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark">ن</div>
      <div>
        <div class="brand-title">شركة النهدين</div>
        <div class="brand-sub">إدارة عمليات توزيع الأدوية</div>
      </div>
    </div>

    <div class="nav-section">عام</div>
    <a class="nav-link <?= $isActive('/') ?>" href="<?= url('/') ?>">لوحة المتابعة الرئيسية</a>

    <div class="nav-section">المبيعات والفواتير</div>
    <?php if ($can('CUSTOMER_READ')): ?>
      <a class="nav-link <?= $isActive('/customers') ?>" href="<?= url('/customers') ?>">العملاء والموثوقية</a>
    <?php endif; ?>
    <?php if ($can('ORDER_READ')): ?>
      <a class="nav-link <?= $isActive('/orders') ?>" href="<?= url('/orders') ?>">طلبات العملاء</a>
    <?php endif; ?>
    <?php if ($can('ORDER_REVIEW')): ?>
      <a class="nav-link <?= $isActive('/orders/inbox') ?>" href="<?= url('/orders/inbox') ?>">صندوق اعتماد الطلبات</a>
    <?php endif; ?>
    <?php if ($can('INVOICE_READ')): ?>
      <a class="nav-link <?= $isActive('/invoices') ?>" href="<?= url('/invoices') ?>">الفواتير (4 نسخ)</a>
    <?php endif; ?>
    <?php if ($can('BONUS_MANAGE')): ?>
      <a class="nav-link <?= $isActive('/bonus') ?>" href="<?= url('/bonus') ?>">بونص الدكاترة (10%)</a>
    <?php endif; ?>

    <div class="nav-section">المخازن والتوزيع</div>
    <?php if ($can('INVENTORY_READ') || $can('ORDER_CREATE')): ?>
      <a class="nav-link <?= $isActive('/products') ?>" href="<?= url('/products') ?>">الأصناف والتشغيلات</a>
    <?php endif; ?>
    <?php if ($can('INVENTORY_READ')): ?>
      <a class="nav-link <?= $isActive('/inventory') ?>" href="<?= url('/inventory') ?>">أرصدة المخزون والصلاحية</a>
      <a class="nav-link <?= $isActive('/inventory/movements') ?>" href="<?= url('/inventory/movements') ?>">حركات المخزون</a>
    <?php endif; ?>
    <?php if ($can('STOCK_COUNT')): ?>
      <a class="nav-link <?= $isActive('/inventory/counts') ?>" href="<?= url('/inventory/counts') ?>">جرد المخزون</a>
    <?php endif; ?>
    <?php if ($can('STOCK_RECEIVE')): ?>
      <a class="nav-link <?= $isActive('/receipts') ?>" href="<?= url('/receipts') ?>">استلام بضاعة واردة</a>
      <a class="nav-link <?= $isActive('/inventory/suppliers') ?>" href="<?= url('/inventory/suppliers') ?>">الموردون</a>
    <?php endif; ?>
    <?php if ($can('STOCK_ISSUE')): ?>
      <a class="nav-link <?= $isActive('/issues') ?>" href="<?= url('/issues') ?>">تجهيز وصرف الطلبات</a>
    <?php endif; ?>
    <?php if ($can('CUSTODY_READ')): ?>
      <a class="nav-link <?= $isActive('/custody') ?>" href="<?= url('/custody') ?>">عهدة المحصلين (مهلة يومين)</a>
    <?php endif; ?>
    <?php if ($can('DAMAGED_MANAGE')): ?>
      <a class="nav-link <?= $isActive('/damaged') ?>" href="<?= url('/damaged') ?>">البضاعة التالفة</a>
    <?php endif; ?>

    <div class="nav-section">المالية والمرتجعات</div>
    <?php if ($can('PAYMENT_COLLECT') || $can('PAYMENT_RECEIVE') || $can('ACCOUNT_READ')): ?>
      <a class="nav-link <?= $isActive('/payments') ?>" href="<?= url('/payments') ?>">المدفوعات وسندات القبض</a>
    <?php endif; ?>
    <?php if ($can('ACCOUNT_READ')): ?>
      <a class="nav-link <?= $isActive('/accounts') ?>" href="<?= url('/accounts') ?>">حسابات العملاء والمحصلين</a>
    <?php endif; ?>
    <?php if ($can('RETURN_REQUEST') || $can('RETURN_INSPECT') || $can('RETURN_SETTLE')): ?>
      <a class="nav-link <?= $isActive('/returns') ?>" href="<?= url('/returns') ?>">المرتجعات والفحص</a>
    <?php endif; ?>

    <div class="nav-section">الإمداد والتقارير</div>
    <?php if ($can('SUPPLY_CREATE') || $can('SUPPLY_BRANCH_DECIDE') || $can('SUPPLY_HQ_DECIDE')): ?>
      <a class="nav-link <?= $isActive('/supply') ?>" href="<?= url('/supply') ?>">طلبات الإمداد</a>
    <?php endif; ?>
    <?php if ($can('TRANSFER_REQUEST') || $can('TRANSFER_APPROVE')): ?>
      <a class="nav-link <?= $isActive('/transfers') ?>" href="<?= url('/transfers') ?>">التحويل بين الفروع</a>
    <?php endif; ?>
    <?php if ($can('REPORT_VIEW')): ?>
      <a class="nav-link <?= $isActive('/reports') ?>" href="<?= url('/reports') ?>">التقارير والإدارة العامة</a>
    <?php endif; ?>

    <?php if ($can('USER_MANAGE') || $can('ROLE_MANAGE') || $can('AUDIT_VIEW')): ?>
      <div class="nav-section">الإدارة والأمان</div>
      <?php if ($can('USER_MANAGE')): ?>
        <a class="nav-link <?= $isActive('/admin/users') ?>" href="<?= url('/admin/users') ?>">المستخدمون</a>
        <a class="nav-link <?= $isActive('/admin/employees') ?>" href="<?= url('/admin/employees') ?>">الموظفون</a>
        <a class="nav-link <?= $isActive('/admin/branches') ?>" href="<?= url('/admin/branches') ?>">الفروع والمناطق</a>
      <?php endif; ?>
      <?php if ($can('ROLE_MANAGE')): ?>
        <a class="nav-link <?= $isActive('/admin/roles') ?>" href="<?= url('/admin/roles') ?>">الأدوار والصلاحيات</a>
        <a class="nav-link <?= $isActive('/admin/settings') ?>" href="<?= url('/admin/settings') ?>">إعدادات السياسات</a>
      <?php endif; ?>
      <?php if ($can('AUDIT_VIEW')): ?>
        <a class="nav-link <?= $isActive('/admin/audit') ?>" href="<?= url('/admin/audit') ?>">سجل التدقيق</a>
      <?php endif; ?>
    <?php endif; ?>
  </aside>

  <div class="main-area">
    <header class="topbar">
      <div class="topbar-title">
        <h1><?= e($pageTitle ?? 'نظام النهدين') ?></h1>
      </div>
      <?php if ($currentUser): ?>
      <div class="topbar-user">
        <span class="user-chip"><?= e($currentUser->fullName) ?> — <?= e(implode(' / ', $currentUser->roleLabels)) ?></span>
        <?php if ($currentUser->branchName): ?>
          <span class="badge badge-info"><?= e($currentUser->branchName) ?></span>
        <?php endif; ?>
        <a class="btn btn-outline btn-sm" href="<?= url('/change-password') ?>">كلمة المرور</a>
        <form method="post" action="<?= url('/logout') ?>" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-danger btn-sm">خروج</button>
        </form>
      </div>
      <?php endif; ?>
    </header>

    <main class="content">
      <?php foreach (($flashes ?? []) as $fl): ?>
        <div class="alert alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= url('/assets/js/app.js') ?>"></script>
</body>
</html>
