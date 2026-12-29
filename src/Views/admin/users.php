<div class="card">
  <div class="card-header"><h2>إنشاء حساب مستخدم جديد (FR-001)</h2></div>
  <form method="post" action="<?= url('/admin/users') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>الموظف</label>
        <select name="employee_id">
          <option value="">— اختياري —</option>
          <?php foreach ($employees as $e): ?>
            <option value="<?= e($e['employee_id']) ?>"><?= e($e['full_name']) ?> (<?= e($e['job_title']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>اسم المستخدم *</label><input name="username" required></div>
      <div class="form-group"><label>كلمة المرور * (8+ حرف كبير/صغير/رقم)</label><input name="password" type="password" required></div>
      <div class="form-group"><label>الدور الأساسي *</label>
        <select name="role_id" required>
          <?php foreach ($roles as $r): ?>
            <option value="<?= e($r['role_id']) ?>"><?= e($r['label_ar']) ?> (<?= e($r['name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="btn btn-primary">إنشاء الحساب</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>قائمة حسابات المستخدمين (FR-007/009/010)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>اسم المستخدم</th><th>الموظف</th><th>الفرع</th><th>الأدوار</th><th>آخر دخول</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><strong><?= e($u['username']) ?></strong></td>
          <td><?= e($u['full_name'] ?: '—') ?></td>
          <td><?= e($u['branch_name'] ?: '—') ?></td>
          <td><?= e($u['role_labels'] ?: '—') ?></td>
          <td class="num"><?= e($u['last_login_at'] ?: 'لم يسجل بعد') ?></td>
          <td><span class="badge <?= $u['status'] === 'ACTIVE' ? 'badge-success' : 'badge-danger' ?>"><?= $u['status'] === 'ACTIVE' ? 'نشط' : 'موقوف' ?></span></td>
          <td>
            <form method="post" action="<?= url('/admin/users/' . $u['user_id'] . '/status') ?>" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="status" value="<?= $u['status'] === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE' ?>">
              <button class="btn <?= $u['status'] === 'ACTIVE' ? 'btn-danger' : 'btn-success' ?> btn-sm"><?= $u['status'] === 'ACTIVE' ? 'تعطيل (حفظ التاريخ)' : 'تفعيل' ?></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
