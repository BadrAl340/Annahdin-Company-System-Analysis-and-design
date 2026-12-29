<div class="grid grid-2">
  <div class="card">
    <div class="card-header"><h2>الفروع</h2></div>
    <form method="post" action="<?= url('/admin/branches') ?>" class="form-row">
      <?= csrf_field() ?>
      <div class="form-group"><input name="code" required placeholder="الرمز: BR-03"></div>
      <div class="form-group"><input name="name" required placeholder="اسم الفرع"></div>
      <div class="form-group"><input name="phone" placeholder="الهاتف"></div>
      <div class="form-group"><button class="btn btn-primary btn-sm">+ إضافة فرع</button></div>
    </form>
    <table class="mt-2">
      <thead><tr><th>الرمز</th><th>الاسم</th><th>النوع</th></tr></thead>
      <tbody>
        <?php foreach ($branches as $b): ?>
          <tr><td class="num"><?= e($b['code']) ?></td><td><strong><?= e($b['name']) ?></strong></td><td><?= $b['is_hq'] ? 'الإدارة العامة' : 'فرع تشغيلي' ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div class="card-header"><h2>المناطق الجغرافية (FR-023)</h2></div>
    <form method="post" action="<?= url('/admin/regions') ?>" class="form-row">
      <?= csrf_field() ?>
      <div class="form-group"><input name="name" required placeholder="اسم المنطقة"></div>
      <div class="form-group"><input name="description" placeholder="وصف"></div>
      <div class="form-group"><button class="btn btn-primary btn-sm">+ إضافة منطقة</button></div>
    </form>
    <table class="mt-2">
      <thead><tr><th>المنطقة</th><th>الوصف</th></tr></thead>
      <tbody>
        <?php foreach ($regions as $r): ?>
          <tr><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['description']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
