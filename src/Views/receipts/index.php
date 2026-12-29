<?php use App\Domain\SourceType; ?>
<div class="card">
  <div class="card-header"><h2>إنشاء محضر استلام بضاعة واردة (UC-08)</h2></div>
  <form method="post" action="<?= url('/receipts') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>المخزن *</label>
        <select name="warehouse_id" required>
          <?php foreach ($warehouses as $w): ?>
            <option value="<?= e($w['warehouse_id']) ?>"><?= e($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>المصدر *</label>
        <select name="source_type">
          <?php foreach (SourceType::labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>المورد (إن وجد)</label>
        <select name="supplier_id">
          <option value="">— الإدارة العامة / غير محدد —</option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= e($s['supplier_id']) ?>"><?= e($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>ربط بطلب إمداد (FR-189)</label>
        <select name="supply_request_id">
          <option value="">— بدون ربط —</option>
          <?php foreach ($supplyRequests as $sr): if ($sr['status'] === 'ACCEPTED'): ?>
            <option value="<?= e($sr['request_id']) ?>"><?= e($sr['request_no']) ?></option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>رقم مستند التوريد/الإخراج المرفق * (BR-042)</label><input name="source_doc_no" required placeholder="DN-2026-001"></div>
      <div class="form-group"><label>ملاحظات</label><input name="notes"></div>
    </div>
    <button class="btn btn-primary">إنشاء المحضر وإضافة الأصناف</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>محاضر الاستلام</h2></div>
  <table>
    <thead><tr><th>رقم المحضر</th><th>المستند المرفق</th><th>المصدر</th><th>المخزن</th><th>إجمالي النقص</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($receipts)): ?>
        <tr><td colspan="7" class="text-muted">لا توجد محاضر استلام بعد.</td></tr>
      <?php else: foreach ($receipts as $r): ?>
      <tr>
        <td class="num"><strong><?= e($r['receipt_no']) ?></strong></td>
        <td class="num"><?= e($r['source_doc_no']) ?></td>
        <td><?= e(SourceType::label($r['source_type'])) ?> <?= $r['supplier_name'] ? '— ' . e($r['supplier_name']) : '' ?></td>
        <td><?= e($r['warehouse_name']) ?></td>
        <td class="num" style="color:<?= (float)$r['total_shortage'] > 0 ? 'var(--danger)' : 'var(--success)' ?>;"><strong><?= qty($r['total_shortage']) ?></strong></td>
        <td><span class="badge <?= $r['status'] === 'APPROVED' ? 'badge-success' : 'badge-warning' ?>"><?= $r['status'] === 'APPROVED' ? 'معتمد' : 'مسودة' ?></span></td>
        <td><a class="btn btn-outline btn-sm" href="<?= url('/receipts/' . $r['receipt_id']) ?>">فتح</a></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
