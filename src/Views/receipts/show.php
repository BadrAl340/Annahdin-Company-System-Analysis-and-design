<?php use App\Domain\GoodsCondition; use App\Domain\SourceType; ?>
<div class="card">
  <div class="card-header">
    <h2>محضر الاستلام: <?= e($receipt['receipt_no']) ?></h2>
    <span class="badge <?= $receipt['status'] === 'APPROVED' ? 'badge-success' : 'badge-warning' ?>"><?= $receipt['status'] === 'APPROVED' ? 'معتمد (مثبّت بالمخزون)' : 'مسودة' ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>المخزن</span><strong><?= e($receipt['warehouse_name']) ?></strong></div>
    <div class="meta-item"><span>المستند المرفق</span><strong><?= e($receipt['source_doc_no']) ?></strong></div>
    <div class="meta-item"><span>المصدر</span><strong><?= e(SourceType::label($receipt['source_type'])) ?></strong></div>
    <div class="meta-item"><span>طلب الإمداد المرتبط</span><strong><?= e($receipt['supply_request_no'] ?: '—') ?></strong></div>
  </div>
</div>

<?php if ($receipt['status'] === 'DRAFT'): ?>
<div class="card">
  <div class="card-header"><h3>إضافة صنف مستلم (تتم مقارنة الكمية الفعلية بالمستند تلقائياً)</h3></div>
  <form method="post" action="<?= url('/receipts/' . $receipt['receipt_id'] . '/items') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>الصنف *</label>
        <select name="product_id" required>
          <?php foreach ($products as $p): ?>
            <option value="<?= e($p['product_id']) ?>"><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>رقم التشغيلة *</label><input name="batch_no" required placeholder="B-2026-NEW"></div>
      <div class="form-group"><label>تاريخ الإنتاج</label><input name="production_date" type="date" value="<?= date('Y-m-d', strtotime('-30 days')) ?>"></div>
      <div class="form-group"><label>تاريخ الانتهاء *</label><input name="expiry_date" type="date" required value="<?= date('Y-m-d', strtotime('+365 days')) ?>"></div>
      <div class="form-group"><label>الكمية بالمستند *</label><input name="document_qty" type="number" step="0.001" min="0" required></div>
      <div class="form-group"><label>الكمية المستلمة فعلياً *</label><input name="received_qty" type="number" step="0.001" min="0" required></div>
      <div class="form-group"><label>حالة البضاعة</label>
        <select name="goods_condition">
          <?php foreach (GoodsCondition::labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="btn btn-primary btn-sm">+ تسجيل الصنف</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h3>تفاصيل الأصناف وتقرير النقص (BR-043 / BR-044)</h3></div>
  <table>
    <thead><tr><th>الصنف</th><th>التشغيلة</th><th>الانتهاء</th><th>المستند</th><th>المستلم فعلياً</th><th>النقص</th><th>الحالة</th></tr></thead>
    <tbody>
      <?php $hasShortage = false; foreach ($items as $it): if ((float)$it['shortage_qty'] > 0) $hasShortage = true; ?>
      <tr>
        <td><?= e($it['product_name']) ?></td>
        <td class="num"><?= e($it['batch_no']) ?></td>
        <td class="num"><?= e($it['expiry_date']) ?></td>
        <td class="num"><?= qty($it['document_qty']) ?></td>
        <td class="num"><strong><?= qty($it['received_qty']) ?></strong></td>
        <td class="num" style="color:<?= (float)$it['shortage_qty'] > 0 ? 'var(--danger)' : 'var(--success)' ?>;"><strong><?= qty($it['shortage_qty']) ?></strong></td>
        <td><span class="badge <?= $it['goods_condition'] === 'GOOD' ? 'badge-success' : 'badge-danger' ?>"><?= e(GoodsCondition::label($it['goods_condition'])) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($hasShortage): ?>
    <div class="alert alert-danger mt-2"><strong>تقرير نقص (FR-103 / BR-044):</strong> يوجد فرق نقص بين الكمية المذكورة في المستند والكمية المستلمة فعلياً — سيتم تثبيت الكمية المستلمة فعلياً فقط في المخزون.</div>
  <?php endif; ?>
  <?php if ($receipt['status'] === 'DRAFT' && !empty($items)): ?>
    <form method="post" action="<?= url('/receipts/' . $receipt['receipt_id'] . '/approve') ?>" class="mt-2" data-confirm="سيتم اعتماد الاستلام وإدخال الكمية الفعلية فقط للمخزون. متابعة؟">
      <?= csrf_field() ?>
      <button class="btn btn-success">اعتماد الاستلام وتحديث المخزون</button>
    </form>
  <?php endif; ?>
</div>
