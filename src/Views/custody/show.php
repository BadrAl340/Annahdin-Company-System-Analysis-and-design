<?php use App\Domain\CustodyStatus; use App\Domain\ProofType; ?>
<?php $isOverdue = ($custody['status'] === 'IN_CUSTODY' && date('Y-m-d H:i:s') > $custody['proof_deadline']); ?>
<?php if ($isOverdue): ?>
  <div class="alert alert-danger"><strong>تجاوز مهلة اليومين (BR-028 / BR-029):</strong> لم يُقدّم إثبات استلام العميل قبل <?= e($custody['proof_deadline']) ?>. يجب إعادة كامل البضاعة إلى المخازن فوراً!</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2>عهدة المحصّل: <?= e($custody['custody_no']) ?></h2>
    <span class="badge <?= $custody['status'] === 'PROOF_CONFIRMED' || $custody['status'] === 'CLOSED' ? 'badge-success' : ($isOverdue ? 'badge-danger' : 'badge-warning') ?>"><?= e(CustodyStatus::label($custody['status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الفاتورة</span><strong><a href="<?= url('/invoices/' . $custody['invoice_id']) ?>"><?= e($custody['invoice_no']) ?></a></strong></div>
    <div class="meta-item"><span>العميل</span><strong><?= e($custody['customer_name']) ?></strong></div>
    <div class="meta-item"><span>المحصّل المسؤول</span><strong><?= e($custody['collector_name']) ?></strong></div>
    <div class="meta-item"><span>تاريخ الإخراج</span><strong><?= e($custody['issued_at']) ?></strong></div>
    <div class="meta-item"><span>آخر موعد للإثبات</span><strong><?= e($custody['proof_deadline']) ?></strong></div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>بنود العهدة والمطابقة (المصروف = المسلّم + المعاد)</h3></div>
  <table>
    <thead><tr><th>الصنف</th><th>التشغيلة</th><th>المصروف</th><th>المسلّم للعميل</th><th>المعاد للمخزن</th><th>المتبقي بالعهدة</th></tr></thead>
    <tbody>
      <?php foreach ($lines as $l): $out = max(0, (float)$l['issued_qty'] - (float)$l['delivered_qty'] - (float)$l['returned_qty']); ?>
      <tr>
        <td><?= e($l['product_name']) ?></td>
        <td class="num"><?= e($l['batch_no']) ?></td>
        <td class="num"><?= qty($l['issued_qty']) ?></td>
        <td class="num"><?= qty($l['delivered_qty']) ?></td>
        <td class="num"><?= qty($l['returned_qty']) ?></td>
        <td class="num"><strong><?= qty($out) ?></strong></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($custody['status'] === 'IN_CUSTODY'): ?>
<div class="grid grid-2">
  <?php if ($authz->hasPermission($currentUser, 'DELIVERY_PROOF_RECORD')): ?>
  <div class="card">
    <div class="card-header"><h3>تسجيل إثبات استلام العميل (UC-05)</h3></div>
    <form method="post" action="<?= url('/custody/' . $custody['custody_id'] . '/delivery') ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-group" style="margin-bottom:10px;">
        <label>وسيلة التوثيق</label>
        <select name="proof_type">
          <?php foreach (ProofType::labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:10px;">
        <label>اسم الموقّع لدى العميل</label>
        <input name="signer_name" required placeholder="اسم الصيدلي أو مسؤول الاستلام">
      </div>
      <div class="form-group" style="margin-bottom:10px;">
        <label>تاريخ ووقت التسليم</label>
        <input name="delivered_at" type="datetime-local" value="<?= date('Y-m-d\TH:i') ?>">
      </div>
      <div class="form-group" style="margin-bottom:10px;">
        <label>رفع صورة الفاتورة الموقّعة (JPG/PNG/PDF)</label>
        <input name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf,.webp">
      </div>
      <div class="form-group" style="margin-bottom:10px;">
        <label>ملاحظات</label>
        <input name="notes">
      </div>
      <button class="btn btn-success">تثبيت استلام العميل</button>
    </form>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><h3>المسار البديل: إعادة كامل البضاعة للمخازن (BR-029/030)</h3></div>
    <form method="post" action="<?= url('/custody/' . $custody['custody_id'] . '/return') ?>" data-confirm="سيتم إعادة الكميات المدخلة إلى المخزون المتاح وتحديث حالة الفاتورة إلى (أعيدت البضاعة). متابعة؟">
      <?= csrf_field() ?>
      <?php foreach ($lines as $l): $out = max(0, (float)$l['issued_qty'] - (float)$l['delivered_qty'] - (float)$l['returned_qty']); ?>
        <div class="form-group" style="margin-bottom:8px;">
          <label><?= e($l['product_name']) ?> (<?= e($l['batch_no']) ?>) — المتبقي: <?= qty($out) ?></label>
          <input type="number" step="0.001" min="0" max="<?= e($out) ?>" name="returned[<?= e($l['line_id']) ?>]" value="<?= e($out) ?>">
        </div>
      <?php endforeach; ?>
      <button class="btn btn-danger">تسجيل إعادة البضاعة ومطابقتها</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($custody['status'] === 'PROOF_CONFIRMED'): ?>
<div class="card">
  <form method="post" action="<?= url('/custody/' . $custody['custody_id'] . '/close') ?>">
    <?= csrf_field() ?>
    <button class="btn btn-primary">إغلاق العهدة نهائياً بعد المطابقة</button>
  </form>
</div>
<?php endif; ?>

<?php if (!empty($proofs)): ?>
<div class="card">
  <div class="card-header"><h3>إثباتات الاستلام الموثّقة</h3></div>
  <table>
    <thead><tr><th>النوع</th><th>الموقّع</th><th>تاريخ التسليم</th><th>التأخير</th><th>المرفق</th></tr></thead>
    <tbody>
      <?php foreach ($proofs as $pf): ?>
      <tr>
        <td><?= e(ProofType::label($pf['proof_type'])) ?></td>
        <td><?= e($pf['signer_name']) ?></td>
        <td class="num"><?= e($pf['delivered_at']) ?></td>
        <td><span class="badge <?= $pf['is_late'] ? 'badge-danger' : 'badge-success' ?>"><?= $pf['is_late'] ? 'متأخر' : 'ضمن المهلة' ?></span></td>
        <td><?php if (!empty($pf['attachment_path'])): ?><a target="_blank" href="<?= url('/' . $pf['attachment_path']) ?>">عرض المرفق</a><?php else: ?>—<?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
