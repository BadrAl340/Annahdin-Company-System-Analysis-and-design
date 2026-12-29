<?php if ($authz->hasPermission($currentUser, 'STOCK_RECEIVE')): ?>
<div class="card">
  <div class="card-header"><h2>إضافة صنف دوائي جديد (FR-085)</h2></div>
  <form method="post" action="<?= url('/products') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>رمز الصنف *</label><input name="code" required placeholder="MED-106"></div>
      <div class="form-group"><label>اسم الصنف *</label><input name="name" required></div>
      <div class="form-group"><label>الوحدة</label><input name="unit" value="علبة"></div>
      <div class="form-group"><label>سعر الوحدة *</label><input name="unit_price" type="number" step="0.01" min="0" required></div>
      <div class="form-group"><label>حجم العبوة</label><input name="pack_size" type="number" min="1" value="1"></div>
    </div>
    <button type="submit" class="btn btn-primary">حفظ الصنف</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>قائمة الأصناف</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الرمز</th><th>اسم الصنف</th><th>الوحدة</th><th>سعر الوحدة</th><th>العبوة</th><th>المتاح الصالح للبيع</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td class="num"><?= e($p['code']) ?></td>
          <td><strong><?= e($p['name']) ?></strong></td>
          <td><?= e($p['unit']) ?></td>
          <td class="num"><?= money($p['unit_price']) ?></td>
          <td class="num"><?= (int)$p['pack_size'] ?></td>
          <td class="num"><?= qty($p['available_qty']) ?></td>
          <td>
            <?php if ($authz->hasPermission($currentUser, 'INVENTORY_READ')): ?>
              <a class="btn btn-outline btn-sm" href="<?= url('/products/' . $p['product_id'] . '/batches') ?>">التشغيلات</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
