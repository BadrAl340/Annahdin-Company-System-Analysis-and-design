<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'شركة النهدين لتوزيع الأدوية') ?></title>
  <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
</head>
<body>
  <div class="auth-page">
    <?= $content ?>
  </div>
</body>
</html>
