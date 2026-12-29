<?php use App\Domain\BonusStatus; use App\Domain\PayPeriod; ?>
<div class="grid grid-2">
  <div class="card">
    <div class="card-header"><h2>تسجيل دكتور جديد (FR-067)</h2></div>
    <form method="post" action="<?= url('/bonus/doctors') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group"><label>اسم الدكتور *</label><input name="name" required></div>
        <div class="form-group"><label>التخصص</label><input name="specialty"></div>
        <div class="form-group"><label>الهاتف</label><input name="phone"></div>
        <div class="form-group"><label>المندوب المرتبط</label>
          <select name="sales_rep_id">
            <option value="">—</option>
            <?php foreach ($reps as $r): ?>
              <option value="<?= e($r['employee_id']) ?>"><?= e($r['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <button class="btn btn-primary btn-sm">حفظ الدكتور</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header"><h2>صرف بونص دوري (شهري / سنوي — FR-073..075)</h2></div>
    <form method="post" action="<?= url('/bonus/pay') ?>" data-confirm="سيتم صرف جميع الاستحقاقات غير المصروفة خلال الفترة ومنع تكرار صرفها. متابعة؟">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group"><label>الدكتور *</label>
          <select name="doctor_id" required>
            <?php foreach ($doctors as $d): ?>
              <option value="<?= e($d['doctor_id']) ?>"><?= e($d['name']) ?> (مستحق: <?= money($d['due_bonus']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>الدورية</label>
          <select name="period">
            <option value="MONTHLY">شهري</option>
            <option value="YEARLY">سنوي</option>
          </select>
        </div>
        <div class="form-group"><label>من تاريخ</label><input type="date" name="period_start" value="<?= date('Y-m-01') ?>" required></div>
        <div class="form-group"><label>إلى تاريخ</label><input type="date" name="period_end" value="<?= date('Y-m-d') ?>" required></div>
      </div>
      <div class="form-group" style="margin-bottom:10px;"><input name="notes" placeholder="ملاحظة الصرف..."></div>
      <button class="btn btn-success btn-sm">اعتماد صرف البونص</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2>قائمة الدكاترة والأرصدة</h2></div>
  <table>
    <thead><tr><th>الاسم</th><th>التخصص</th><th>المندوب</th><th>الرصيد المستحق</th><th>المصروف سابقاً</th></tr></thead>
    <tbody>
      <?php foreach ($doctors as $d): ?>
      <tr>
        <td><strong><?= e($d['name']) ?></strong></td>
        <td><?= e($d['specialty']) ?></td>
        <td><?= e($d['rep_name'] ?: '—') ?></td>
        <td class="num"><strong><?= money($d['due_bonus']) ?></strong></td>
        <td class="num"><?= money($d['paid_bonus']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-header"><h2>مستندات استحقاق البونص (10% — منفصلة عن الفاتورة BR-015)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم المستند</th><th>الدكتور</th><th>الفاتورة</th><th>أساس الاحتساب</th><th>المبلغ</th><th>تعديل مرتجع</th><th>الصافي</th><th>الحالة</th></tr></thead>
      <tbody>
        <?php if (empty($bonuses)): ?>
          <tr><td colspan="8" class="text-muted">لا توجد استحقاقات مسجلة بعد.</td></tr>
        <?php else: foreach ($bonuses as $b): $net = max(0, (float)$b['amount'] - (float)$b['adjusted_amount']); ?>
        <tr>
          <td class="num"><?= e($b['bonus_no']) ?></td>
          <td><?= e($b['doctor_name']) ?></td>
          <td><a href="<?= url('/invoices/' . $b['invoice_id']) ?>"><?= e($b['invoice_no']) ?></a></td>
          <td class="num"><?= money($b['calculation_base']) ?></td>
          <td class="num"><?= money($b['amount']) ?></td>
          <td class="num"><?= money($b['adjusted_amount']) ?></td>
          <td class="num"><strong><?= money($net) ?></strong></td>
          <td><span class="badge <?= $b['status'] === 'PAID' ? 'badge-success' : ($b['status'] === 'ADJUSTED' ? 'badge-warning' : 'badge-info') ?>"><?= e(BonusStatus::label($b['status'])) ?></span></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($payments)): ?>
<div class="card">
  <div class="card-header"><h2>سجل سندات صرف البونص</h2></div>
  <table>
    <thead><tr><th>رقم السند</th><th>الدكتور</th><th>الدورية</th><th>الفترة</th><th>المبلغ المصروف</th><th>تاريخ الصرف</th></tr></thead>
    <tbody>
      <?php foreach ($payments as $p): ?>
      <tr>
        <td class="num"><?= e($p['payment_no']) ?></td>
        <td><?= e($p['doctor_name']) ?></td>
        <td><?= e(PayPeriod::label($p['period'])) ?></td>
        <td class="num"><?= e($p['period_start']) ?> ← <?= e($p['period_end']) ?></td>
        <td class="num"><strong><?= money($p['amount_paid']) ?></strong></td>
        <td class="num"><?= e($p['paid_at']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
