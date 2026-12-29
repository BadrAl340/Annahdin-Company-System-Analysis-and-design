<?php if ($authz->hasPermission($currentUser, 'STOCK_RECEIVE')): ?>
<div class="card">
  <div class="card-header"><h2>إضافة تشغيلة جديدة للصنف: <?= e($product['name']) ?></h2></div>
  <form method="post" action="<?= url('/products/' . $product['product_id'] . '/batches') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>رقم التشغيلة *</label><input name="batch_no" required placeholder="B-2026-01"></div>
      <div class="form-group"><label>تاريخ الإنتاج *</label><input name="production_date" type="date" required></div>
      <div class="form-group"><label>تاريخ الانتهاء *</label><input name="expiry_date" type="date" required></div>
    </div>
    <button type="submit" class="btn btn-primary">تسجيل التشغيلة</button>
    <a href="<?= url('/products') ?>" class="btn btn-outline">رجوع</a>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>التشغيلات المسجلة (FR-088/089)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم التشغيلة</th><th>تاريخ الإنتاج</th><th>تاريخ الانتهاء</th><th>المتاح</th><th>الحالة</th></tr></thead>
      <tbody>
        <?php $today = date('Y-m-d'); foreach ($batches as $b): $expired = $b['expiry_date'] <= $today; ?>
        <tr>
          <td class="num"><strong><?= e($b['batch_no']) ?></strong></td>
          <td class="num"><?= e($b['production_date']) ?></td>
          <td class="num"><?= e($b['expiry_date']) ?></td>
          <td class="num"><?= qty($b['available_qty']) ?></td>
          <td><span class="badge <?= $expired ? 'badge-danger' : 'badge-success' ?>"><?= $expired ? 'منتهية الصلاحية (ممنوع الصرف)' : 'صالحة' ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
