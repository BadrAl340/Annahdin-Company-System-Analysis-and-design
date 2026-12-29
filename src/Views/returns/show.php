<?php use App\Domain\InspectionResult; use App\Domain\ReturnStatus; use App\Domain\SettlementMethod; ?>
<div class="card">
  <div class="card-header">
    <h2>المرتجع رقم: <?= e($ret['return_no']) ?></h2>
    <span class="badge badge-info"><?= e(ReturnStatus::label($ret['status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الفاتورة الأصلية (دون تعديل)</span><strong><a href="<?= url('/invoices/' . $ret['invoice_id']) ?>"><?= e($ret['invoice_no']) ?></a></strong></div>
    <div class="meta-item"><span>العميل</span><strong><?= e($ret['customer_name']) ?></strong></div>
    <div class="meta-item"><span>المحصّل</span><strong><?= e($ret['collector_name']) ?></strong></div>
    <div class="meta-item"><span>السبب</span><strong><?= e($ret['reason']) ?></strong></div>
  </div>

  <?php if ($ret['status'] === 'REQUESTED' && $authz->hasPermission($currentUser, 'RETURN_REQUEST')): ?>
    <form method="post" action="<?= url('/returns/' . $ret['return_id'] . '/hand') ?>" class="mt-2">
      <?= csrf_field() ?>
      <button class="btn btn-warning">تسليم البضاعة المرتجعة إلى مدير المخازن للفحص</button>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><h3>بنود المرتجع ونتيجة الفحص (لا يُعاد للمخزون إلا الصالح بعد الفحص — BR-049)</h3></div>
  <?php if (in_array($ret['status'], ['HANDED_TO_WAREHOUSE', 'UNDER_INSPECTION'], true) && $authz->hasPermission($currentUser, 'RETURN_INSPECT')): ?>
    <form method="post" action="<?= url('/returns/' . $ret['return_id'] . '/inspect') ?>">
      <?= csrf_field() ?>
      <table>
        <thead><tr><th>الصنف</th><th>التشغيلة</th><th>الكمية المرتجعة</th><th>حصة المدفوع / المجاني</th><th>نتيجة الفحص</th><th>المقبول للتخزين</th><th>سبب الرفض</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e($it['product_name']) ?></td>
            <td class="num"><?= e($it['batch_no']) ?></td>
            <td class="num"><?= qty($it['returned_qty']) ?></td>
            <td class="num"><?= qty($it['paid_qty_portion']) ?> / <?= qty($it['free_qty_portion']) ?></td>
            <td>
              <select name="inspect[<?= e($it['return_item_id']) ?>][result]">
                <?php foreach (InspectionResult::labels() as $k => $lbl): ?>
                  <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td style="max-width:110px;"><input type="number" step="0.001" min="0" max="<?= e($it['returned_qty']) ?>" name="inspect[<?= e($it['return_item_id']) ?>][accepted_qty]" value="<?= e($it['returned_qty']) ?>"></td>
            <td><input name="inspect[<?= e($it['return_item_id']) ?>][reason]" placeholder="إن وجد"></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <button class="btn btn-success mt-2">اعتماد نتيجة الفحص</button>
    </form>
  <?php else: ?>
    <table>
      <thead><tr><th>الصنف</th><th>التشغيلة</th><th>المرتجع</th><th>المقبول</th><th>المرفوض</th><th>نتيجة الفحص</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['product_name']) ?></td>
          <td class="num"><?= e($it['batch_no']) ?></td>
          <td class="num"><?= qty($it['returned_qty']) ?></td>
          <td class="num"><?= qty($it['accepted_qty']) ?></td>
          <td class="num"><?= qty($it['rejected_qty']) ?></td>
          <td><?= $it['inspection'] ? e(InspectionResult::label($it['inspection'])) : 'بانتظار الفحص' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php if ($ret['status'] === 'INSPECTED' && $authz->hasPermission($currentUser, 'RETURN_SETTLE')): ?>
<div class="card">
  <div class="card-header"><h3>التسوية المالية للمرتجع (بالسعر المتفق عليه مع مراعاة المجاني — BR-052/053)</h3></div>
  <form method="post" action="<?= url('/returns/' . $ret['return_id'] . '/settle') ?>" class="form-row">
    <?= csrf_field() ?>
    <div class="form-group">
      <label>طريقة التسوية (OPEN-13)</label>
      <select name="method">
        <?php foreach (SettlementMethod::labels() as $k => $lbl): ?>
          <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="grid-column:span 2;"><label>ملاحظات التسوية</label><input name="notes"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-accent">تنفيذ التسوية المالية</button></div>
  </form>
</div>
<?php endif; ?>

<?php if ($settlement): ?>
<div class="card" style="border-right:4px solid var(--success);">
  <div class="card-header"><h3>ملخص التسوية المالية المعتمدة</h3></div>
  <div class="meta-grid">
    <div class="meta-item"><span>قيمة الجزء المدفوع</span><strong><?= money($settlement['paid_qty_value']) ?></strong></div>
    <div class="meta-item"><span>قيمة الجزء المجاني (معفى)</span><strong><?= money($settlement['free_qty_adjustment']) ?></strong></div>
    <div class="meta-item"><span>صافي القيمة المسوّاة</span><strong><?= money($settlement['total_value']) ?></strong></div>
    <div class="meta-item"><span>الطريقة</span><strong><?= e(SettlementMethod::label($settlement['method'])) ?></strong></div>
  </div>
  <p class="text-muted mt-2 mb-0" style="font-size:12.5px;"><strong>أساس الحساب:</strong> <?= e($settlement['agreed_unit_price_basis']) ?></p>
</div>
<?php endif; ?>
