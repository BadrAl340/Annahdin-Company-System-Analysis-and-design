<div class="auth-card">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
    <div class="brand-mark" style="width:46px;height:46px;font-size:21px;">ن</div>
    <div>
      <h1>نظام شركة النهدين</h1>
      <p class="sub mb-0">إدارة عمليات توزيع الأدوية (PHP نقي بدون API)</p>
    </div>
  </div>

  <?php foreach (($flashes ?? []) as $fl): ?>
    <div class="alert alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div>
  <?php endforeach; ?>

  <form method="post" action="<?= url('/login') ?>">
    <?= csrf_field() ?>
    <div class="form-group" style="margin-bottom:12px;">
      <label for="username">اسم المستخدم</label>
      <input id="username" name="username" type="text" required autofocus placeholder="مثال: admin">
    </div>
    <div class="form-group" style="margin-bottom:16px;">
      <label for="password">كلمة المرور</label>
      <input id="password" name="password" type="password" required placeholder="••••••••">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">تسجيل الدخول</button>
  </form>

  <div class="demo-box">
    <strong>حسابات تجريبية (كلمة المرور: <code>Nahdain@2026</code>):</strong><br>
    <code>admin</code> مدير النظام • <code>rep1</code> مندوب • <code>collector1</code> محصّل •
    <code>accountant</code> محاسب • <code>warehouse</code> مخازن • <code>branch_mgr</code> مدير فرع • <code>hq_admin</code> الإدارة العامة
  </div>
</div>
