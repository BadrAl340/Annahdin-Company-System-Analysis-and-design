<div class="card">
  <div class="card-header"><h2>إضافة مورد جديد</h2></div>
  <form method="post" action="<?= url('/inventory/suppliers') ?>" class="form-row">
    <?= csrf_field() ?>
    <div class="form-group"><label>اسم المورد *</label><input name="name" required></div>
    <div class="form-group"><label>الهاتف</label><input name="phone"></div>
    <div class="form-group"><label>العنوان</label><input name="address"></div>
    <div class="form-group" style="justify-content:flex-end;max-width:150px;"><button class="btn btn-primary">حفظ</button></div>
  </form>
</div>
<div class="card">
  <div class="card-header"><h2>قائمة الموردين</h2></div>
  <table>
    <thead><tr><th>الاسم</th><th>الهاتف</th><th>العنوان</th></tr></thead>
    <tbody>
      <?php foreach ($suppliers as $s): ?>
        <tr><td><strong><?= e($s['name']) ?></strong></td><td class="num"><?= e($s['phone']) ?></td><td><?= e($s['address']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
