<div class="card">
  <div class="card-header"><h2>إدارة مصفوفة الأدوار والصلاحيات ونطاق البيانات (RBAC — NFR-003)</h2></div>
  <form method="get" action="<?= url('/admin/roles') ?>" class="form-row" style="max-width:420px;">
    <select name="role_id" onchange="this.form.submit()">
      <?php foreach ($roles as $r): ?>
        <option value="<?= e($r['role_id']) ?>" <?= $selectedRoleId === $r['role_id'] ? 'selected' : '' ?>><?= e($r['label_ar']) ?> (<?= e($r['name']) ?>)</option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if ($selectedRoleId): ?>
  <form method="post" action="<?= url('/admin/roles/' . $selectedRoleId) ?>" class="mt-2">
    <?= csrf_field() ?>
    <table>
      <thead><tr><th>رمز الصلاحية</th><th>الوصف</th><th>حساسة</th><th>نطاق الصلاحية</th></tr></thead>
      <tbody>
        <?php foreach ($permissions as $p): $cur = $currentGrants[$p['permission_id']] ?? ''; ?>
        <tr>
          <td><code><?= e($p['code']) ?></code></td>
          <td><?= e($p['label_ar']) ?></td>
          <td><?php if (!empty($p['is_sensitive'])): ?><span class="badge badge-danger">حساسة</span><?php else: ?>—<?php endif; ?></td>
          <td style="max-width:200px;">
            <select name="grants[<?= e($p['permission_id']) ?>]">
              <option value="" <?= $cur === '' ? 'selected' : '' ?>>غير ممنوحة</option>
              <option value="ALL" <?= $cur === 'ALL' ? 'selected' : '' ?>>الكل (ALL)</option>
              <option value="BRANCH" <?= $cur === 'BRANCH' ? 'selected' : '' ?>>الفرع فقط (BRANCH)</option>
              <option value="ASSIGNED" <?= $cur === 'ASSIGNED' ? 'selected' : '' ?>>المُسندة له (ASSIGNED)</option>
              <option value="OWN" <?= $cur === 'OWN' ? 'selected' : '' ?>>سجلاته فقط (OWN)</option>
            </select>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <button class="btn btn-primary mt-2">حفظ الصلاحيات</button>
  </form>
  <?php endif; ?>
</div>
