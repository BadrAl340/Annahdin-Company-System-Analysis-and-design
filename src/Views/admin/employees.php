<div class="card">
  <div class="card-header"><h2>تسجيل موظف جديد (FR-021..024)</h2></div>
  <form method="post" action="<?= url('/admin/employees') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>الاسم الكامل *</label><input name="full_name" required></div>
      <div class="form-group"><label>المسمى الوظيفي *</label><input name="job_title" required placeholder="محصل مبيعات / مندوب"></div>
      <div class="form-group"><label>الدور الوظيفي *</label>
        <select name="employee_role" required>
          <option value="SALES_REP">مندوب مبيعات</option>
          <option value="COLLECTOR">محصّل (يُفتح له حساب تلقائياً)</option>
          <option value="ACCOUNTANT">محاسب</option>
          <option value="WAREHOUSE_MANAGER">مدير مخازن</option>
          <option value="BRANCH_MANAGER">مدير فرع</option>
          <option value="HQ_ADMIN">الإدارة العامة</option>
          <option value="SYSTEM_ADMIN">مدير النظام</option>
        </select>
      </div>
      <div class="form-group"><label>الفرع *</label>
        <select name="branch_id" required>
          <?php foreach ($branches as $b): ?>
            <option value="<?= e($b['branch_id']) ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>الهاتف</label><input name="phone"></div>
    </div>
    <button class="btn btn-primary">حفظ الموظف</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>قائمة الموظفين</h2></div>
  <table>
    <thead><tr><th>الاسم</th><th>الوظيفة</th><th>الفرع</th><th>المناطق</th><th>المستخدم</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($employees as $e): ?>
      <tr>
        <td><strong><?= e($e['full_name']) ?></strong></td>
        <td><?= e($e['job_title']) ?></td>
        <td><?= e($e['branch_name']) ?></td>
        <td><?= e($e['region_names'] ?: '—') ?></td>
        <td><?= e($e['username'] ?: '—') ?></td>
        <td><span class="badge <?= $e['status'] === 'ACTIVE' ? 'badge-success' : 'badge-danger' ?>"><?= $e['status'] === 'ACTIVE' ? 'نشط' : 'موقوف' ?></span></td>
        <td>
          <form method="post" action="<?= url('/admin/employees/' . $e['employee_id'] . '/status') ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= $e['status'] === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE' ?>">
            <button class="btn btn-outline btn-sm"><?= $e['status'] === 'ACTIVE' ? 'إيقاف' : 'تفعيل' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
