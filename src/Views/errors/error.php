<div class="auth-card" style="text-align:center;">
  <h1 style="font-size:46px;color:var(--danger);margin-bottom:8px;"><?= (int)($code ?? 500) ?></h1>
  <p style="font-size:15px;margin-bottom:18px;"><?= e($message ?? 'حدث خطأ') ?></p>
  <a href="<?= url('/') ?>" class="btn btn-primary">العودة للرئيسية</a>
</div>
