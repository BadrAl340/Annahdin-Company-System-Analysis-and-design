<div class="card">
  <div class="card-header"><h2>بدء جلسة جرد مخزني جديدة (FR-092/093)</h2></div>
  <form method="post" action="<?= url('/inventory/counts') ?>" class="form-row">
    <?= csrf_field() ?>
    <div class="form-group">
      <label>المخزن</label>
      <select name="warehouse_id" required>
        <?php foreach ($warehouses as $w): ?>
          <option value="<?= e($w['warehouse_id']) ?>"><?= e($w['name']) ?> (<?= e($w['branch_name']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>ملاحظات الجرد</label><input name="notes" placeholder="جرد شهري / ربع سنوي"></div>
    <div class="form-group" style="justify-content:flex-end;max-width:170px;"><button class="btn btn-primary">بدء الجرد</button></div>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>جلسات الجرد السابقة</h2></div>
  <table>
    <thead><tr><th>رقم الجرد</th><th>المخزن</th><th>التاريخ</th><th>الحالة</th><th>المستخدم</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($counts)): ?>
        <tr><td colspan="6" class="text-muted">لا توجد جلسات جرد بعد.</td></tr>
      <?php else: foreach ($counts as $c): ?>
        <tr>
          <td class="num"><strong><?= e($c['count_no']) ?></strong></td>
          <td><?= e($c['warehouse_name']) ?></td>
          <td class="num"><?= e($c['counted_at']) ?></td>
          <td><span class="badge <?= $c['status'] === 'APPROVED' ? 'badge-success' : 'badge-warning' ?>"><?= $c['status'] === 'APPROVED' ? 'معتمد' : 'قيد الجرد' ?></span></td>
          <td><?= e($c['username']) ?></td>
          <td><a class="btn btn-outline btn-sm" href="<?= url('/inventory/counts/' . $c['count_id']) ?>">فتح</a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
