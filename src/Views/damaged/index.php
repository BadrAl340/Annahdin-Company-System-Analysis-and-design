<?php use App\Domain\DamageSource; use App\Domain\DamageStatus; ?>
<div class="card">
  <div class="card-header"><h2>تسجيل بضاعة تالفة وعزلها عن المخزون المتاح (FR-175..179, BR-047)</h2></div>
  <form method="post" action="<?= url('/damaged') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>المخزن *</label>
        <select name="warehouse_id" required>
          <?php foreach ($warehouses as $w): ?>
            <option value="<?= e($w['warehouse_id']) ?>"><?= e($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>الصنف *</label>
        <select name="product_id" required>
          <?php foreach ($products as $p): ?>
            <option value="<?= e($p['product_id']) ?>"><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>التشغيلة *</label>
        <select name="batch_id" required>
          <?php foreach ($batches as $b): ?>
            <option value="<?= e($b['batch_id']) ?>"><?= e($b['product_name']) ?> — <?= e($b['batch_no']) ?> (<?= e($b['expiry_date']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>الكمية *</label><input name="quantity" type="number" step="0.001" min="0.001" required></div>
      <div class="form-group"><label>مصدر التلف</label>
        <select name="source">
          <?php foreach (DamageSource::labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>صور التلف (اختياري)</label><input type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp"></div>
    </div>
    <div class="form-group" style="margin-bottom:10px;"><label>سبب التلف</label><input name="reason" required placeholder="مثال: كسر أثناء النقل أو انتهاء صلاحية"></div>
    <button class="btn btn-danger">تسجيل وعزل البضاعة التالفة</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>سجل البضاعة التالفة المعزولة</h2></div>
  <table>
    <thead><tr><th>الرقم</th><th>الصنف</th><th>التشغيلة</th><th>الكمية</th><th>المصدر</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($records)): ?>
        <tr><td colspan="7" class="text-muted">لا توجد سجلات تالف حالياً.</td></tr>
      <?php else: foreach ($records as $r): ?>
      <tr>
        <td class="num"><strong><?= e($r['damaged_no']) ?></strong></td>
        <td><?= e($r['product_name']) ?></td>
        <td class="num"><?= e($r['batch_no']) ?></td>
        <td class="num"><?= qty($r['quantity']) ?></td>
        <td><?= e(DamageSource::label($r['source'])) ?></td>
        <td><span class="badge <?= $r['status'] === 'QUARANTINED' ? 'badge-danger' : 'badge-muted' ?>"><?= e(DamageStatus::label($r['status'])) ?></span></td>
        <td><a class="btn btn-outline btn-sm" href="<?= url('/damaged/' . $r['damaged_id']) ?>">التفاصيل</a></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
