<?php
use App\Domain\CustomerType;
use App\Domain\TrustStatus;
$c = $history['customer'];
?>
<?php foreach ($history['warnings'] as $w): ?>
  <div class="alert alert-warning"><strong>تنبيه (FR-054):</strong> <?= e($w) ?> — (ملاحظة: حجم المديونية وحده لا يغيّر تصنيف الموثوقية تلقائياً FR-053).</div>
<?php endforeach; ?>

<div class="card">
  <div class="card-header">
    <h2>ملف العميل: <?= e($c['name']) ?></h2>
    <span class="badge <?= $c['trust_status'] === 'TRUSTED' ? 'badge-success' : 'badge-danger' ?>"><?= e(TrustStatus::label($c['trust_status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الرمز</span><strong><?= e($c['code']) ?></strong></div>
    <div class="meta-item"><span>النوع</span><strong><?= e(CustomerType::label($c['type'])) ?></strong></div>
    <div class="meta-item"><span>المنطقة</span><strong><?= e($c['region_name']) ?></strong></div>
    <div class="meta-item"><span>الهاتف</span><strong><?= e($c['phone'] ?: '—') ?></strong></div>
    <div class="meta-item"><span>رصيد المديونية</span><strong><?= money($c['account_balance']) ?></strong></div>
    <div class="meta-item"><span>كشف الحساب</span><strong><?php if (!empty($c['account_id'])): ?><a href="<?= url('/accounts/' . $c['account_id'] . '/statement') ?>">عرض الكشف ←</a><?php else: ?>—<?php endif; ?></strong></div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-header"><h3>تغيير حالة الموثوقية (FR-050 / FR-051)</h3></div>
    <?php if ($authz->hasPermission($currentUser, 'CUSTOMER_TRUST_CHANGE')): ?>
      <form method="post" action="<?= url('/customers/' . $c['customer_id'] . '/trust') ?>">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group">
            <label>الحالة الجديدة</label>
            <select name="trust_status">
              <option value="TRUSTED" <?= $c['trust_status'] === 'TRUSTED' ? 'selected' : '' ?>>موثوق</option>
              <option value="UNTRUSTED" <?= $c['trust_status'] === 'UNTRUSTED' ? 'selected' : '' ?>>غير موثوق</option>
            </select>
          </div>
          <div class="form-group">
            <label>سبب التغيير *</label>
            <input name="reason" required placeholder="مثال: تأخر متكرر في السداد أو التزام ممتاز">
          </div>
        </div>
        <button type="submit" class="btn btn-warning btn-sm">تحديث وتوثيق الموثوقية</button>
      </form>
    <?php endif; ?>
    <div class="table-wrap mt-2">
      <table>
        <thead><tr><th>التاريخ</th><th>من ← إلى</th><th>السبب</th><th>بواسطة</th></tr></thead>
        <tbody>
          <?php if (empty($history['trust_changes'])): ?>
            <tr><td colspan="4" class="text-muted">لا توجد تغييرات سابقة.</td></tr>
          <?php else: foreach ($history['trust_changes'] as $tc): ?>
            <tr>
              <td class="num"><?= e($tc['changed_at']) ?></td>
              <td><?= e(TrustStatus::label($tc['old_status'])) ?> ← <?= e(TrustStatus::label($tc['new_status'])) ?></td>
              <td><?= e($tc['reason']) ?></td>
              <td><?= e($tc['employee_name'] ?: $tc['username']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3>المحصلون المرتبطون بالعميل (BR-033 / FR-019)</h3></div>
    <p class="text-muted mt-0" style="font-size:12px;">لا يُفترض محصّل واحد حصري؛ يمكن ربط العميل بأكثر من محصّل مع حفظ التاريخ.</p>
    <?php if ($authz->hasPermission($currentUser, 'CUSTOMER_MANAGE')): ?>
      <form method="post" action="<?= url('/customers/' . $c['customer_id'] . '/collectors') ?>" class="form-row">
        <?= csrf_field() ?>
        <div class="form-group">
          <select name="collector_id" required>
            <?php foreach ($collectors as $col): ?>
              <option value="<?= e($col['employee_id']) ?>"><?= e($col['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><input name="notes" placeholder="ملاحظة"></div>
        <div class="form-group"><button type="submit" class="btn btn-primary btn-sm">+ ربط محصّل</button></div>
      </form>
    <?php endif; ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>المحصّل</th><th>من</th><th>إلى</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($history['relations'] as $rel): ?>
            <tr>
              <td><?= e($rel['collector_name']) ?></td>
              <td class="num"><?= e($rel['valid_from']) ?></td>
              <td class="num"><?= e($rel['valid_to'] ?: 'مستمر') ?></td>
              <td><span class="badge <?= $rel['active'] ? 'badge-success' : 'badge-muted' ?>"><?= $rel['active'] ? 'نشط' : 'مغلق' ?></span></td>
              <td>
                <?php if ($rel['active'] && $authz->hasPermission($currentUser, 'CUSTOMER_MANAGE')): ?>
                  <form method="post" action="<?= url('/customers/' . $c['customer_id'] . '/collectors/close') ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="relation_id" value="<?= e($rel['relation_id']) ?>">
                    <button class="btn btn-outline btn-sm" type="submit">إغلاق</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>سجل الفواتير والمدفوعات للعميل (FR-015/016)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>المحصّل</th><th>الإجمالي</th><th>المدفوع</th><th>المتبقي</th></tr></thead>
      <tbody>
        <?php if (empty($history['invoices'])): ?>
          <tr><td colspan="6" class="text-muted">لا توجد فواتير بعد.</td></tr>
        <?php else: foreach ($history['invoices'] as $inv): ?>
          <tr>
            <td><a href="<?= url('/invoices/' . $inv['invoice_id']) ?>"><?= e($inv['invoice_no']) ?></a></td>
            <td class="num"><?= e($inv['issued_at']) ?></td>
            <td><?= e($inv['collector_name']) ?></td>
            <td class="num"><?= money($inv['total_amount']) ?></td>
            <td class="num"><?= money($inv['paid_amount']) ?></td>
            <td class="num"><?= money($inv['remaining_amount']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
