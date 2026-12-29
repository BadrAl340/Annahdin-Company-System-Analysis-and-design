<?php use App\Domain\PaymentStatus; ?>
<?php if ($authz->hasPermission($currentUser, 'PAYMENT_COLLECT') || $authz->hasPermission($currentUser, 'PAYMENT_RECEIVE')): ?>
<div class="card">
  <div class="card-header"><h2>تسجيل دفعة مالية / سند قبض جديد (UC-06)</h2></div>
  <form method="post" action="<?= url('/payments') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>العميل *</label>
        <select name="customer_id" required>
          <?php foreach ($customers as $c): ?>
            <option value="<?= e($c['customer_id']) ?>"><?= e($c['name']) ?> (مديونية: <?= money($c['account_balance']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>المحصّل المستلم للمبلغ *</label>
        <select name="collector_id" required>
          <?php foreach ($collectors as $col): ?>
            <option value="<?= e($col['employee_id']) ?>" <?= $currentUser->employeeId === $col['employee_id'] ? 'selected' : '' ?>><?= e($col['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>المبلغ *</label><input name="amount" type="number" step="0.01" min="0.01" required></div>
      <div class="form-group"><label>طريقة الدفع</label>
        <select name="method"><option value="CASH">نقدي</option><option value="TRANSFER">حوالة بنكية</option></select>
      </div>
      <div class="form-group"><label>ملاحظات</label><input name="notes"></div>
    </div>
    <button class="btn btn-primary">تسجيل سند القبض</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>سجل المدفوعات وسندات القبض</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم السند</th><th>التاريخ</th><th>العميل</th><th>المحصّل</th><th>المبلغ</th><th>الموزع</th><th>غير موزع</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="9" class="text-muted">لا توجد مدفوعات مسجلة بعد.</td></tr>
        <?php else: foreach ($payments as $p): ?>
        <tr>
          <td class="num"><strong><?= e($p['receipt_no']) ?></strong></td>
          <td class="num"><?= e($p['paid_at']) ?></td>
          <td><?= e($p['customer_name']) ?></td>
          <td><?= e($p['collector_name']) ?></td>
          <td class="num"><strong><?= money($p['amount']) ?></strong></td>
          <td class="num"><?= money($p['allocated_amount']) ?></td>
          <td class="num"><?= money($p['unallocated_amount']) ?></td>
          <td><span class="badge <?= $p['status'] === 'ALLOCATED' ? 'badge-success' : ($p['status'] === 'COLLECTED' ? 'badge-warning' : 'badge-info') ?>"><?= e(PaymentStatus::label($p['status'])) ?></span></td>
          <td><a class="btn btn-outline btn-sm" href="<?= url('/payments/' . $p['payment_id']) ?>">إدارة وتخصيص</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
