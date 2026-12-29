<div class="grid grid-2">
  <div class="card">
    <div class="card-header"><h2>حسابات المحصلين المستقلة (BR-031)</h2></div>
    <table>
      <thead><tr><th>المحصّل</th><th>الفرع</th><th>رقم الحساب</th><th>الرصيد</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($collectorAccounts as $a): ?>
        <tr>
          <td><strong><?= e($a['owner_name']) ?></strong></td>
          <td><?= e($a['branch_name']) ?></td>
          <td class="num"><?= e($a['account_code']) ?></td>
          <td class="num"><strong><?= money($a['balance']) ?></strong></td>
          <td><a class="btn btn-outline btn-sm" href="<?= url('/accounts/' . $a['account_id'] . '/statement') ?>">كشف حساب</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div class="card-header"><h2>حسابات العملاء</h2></div>
    <table>
      <thead><tr><th>العميل</th><th>رقم الحساب</th><th>الرصيد المستحق</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($customerAccounts as $a): ?>
        <tr>
          <td><strong><?= e($a['owner_name']) ?></strong></td>
          <td class="num"><?= e($a['account_code']) ?></td>
          <td class="num"><strong><?= money($a['balance']) ?></strong></td>
          <td><a class="btn btn-outline btn-sm" href="<?= url('/accounts/' . $a['account_id'] . '/statement') ?>">كشف حساب</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($authz->hasPermission($currentUser, 'ACCOUNT_SETTLE')): ?>
<div class="card">
  <div class="card-header"><h2>إجراء تسوية دورية لحساب محصّل (FR-140..143)</h2></div>
  <form method="post" action="<?= url('/accounts/reconcile') ?>" class="form-row">
    <?= csrf_field() ?>
    <div class="form-group"><label>المحصّل</label>
      <select name="collector_id" required>
        <?php foreach ($activeCollectors as $col): ?>
          <option value="<?= e($col['employee_id']) ?>"><?= e($col['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>من تاريخ</label><input type="date" name="period_start" value="<?= date('Y-m-01') ?>" required></div>
    <div class="form-group"><label>إلى تاريخ</label><input type="date" name="period_end" value="<?= date('Y-m-d') ?>" required></div>
    <div class="form-group"><label>ملاحظات</label><input name="notes" placeholder="تسوية نهاية الشهر"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary">إنشاء التسوية والمقارنة</button></div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>سجل التسويات الدورية للمحصلين</h2></div>
  <table>
    <thead><tr><th>الرقم</th><th>المحصّل</th><th>الفترة</th><th>الرصيد الدفتري</th><th>السندات المستلمة</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($settlements)): ?>
        <tr><td colspan="7" class="text-muted">لا توجد تسويات بعد.</td></tr>
      <?php else: foreach ($settlements as $s): ?>
      <tr>
        <td class="num"><?= e($s['settlement_no']) ?></td>
        <td><?= e($s['collector_name']) ?></td>
        <td class="num"><?= e($s['period_start']) ?> ← <?= e($s['period_end']) ?></td>
        <td class="num"><?= money($s['book_balance']) ?></td>
        <td class="num"><?= money($s['recorded_payments']) ?></td>
        <td><span class="badge <?= $s['status'] === 'APPROVED' ? 'badge-success' : 'badge-warning' ?>"><?= $s['status'] === 'APPROVED' ? 'معتمدة' : 'بانتظار الاعتماد' ?></span></td>
        <td>
          <?php if ($s['status'] === 'PENDING' && $authz->hasPermission($currentUser, 'ACCOUNT_SETTLE')): ?>
            <form method="post" action="<?= url('/accounts/settlements/' . $s['settlement_id'] . '/approve') ?>" class="inline-form">
              <?= csrf_field() ?>
              <button class="btn btn-success btn-sm">اعتماد</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
