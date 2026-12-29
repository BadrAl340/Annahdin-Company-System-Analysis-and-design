<div class="card">
  <div class="card-header"><h2>سجل التدقيق والمراقبة — للقراءة فقط (FR-224..230 / NFR-010)</h2></div>
  <form method="get" action="<?= url('/admin/audit') ?>" class="form-row">
    <div class="form-group"><label>المستخدم</label><input name="username" value="<?= e($filter['username'] ?? '') ?>"></div>
    <div class="form-group"><label>نوع العملية</label><input name="operation" value="<?= e($filter['operation'] ?? '') ?>" placeholder="ORDER_APPROVED"></div>
    <div class="form-group"><label>رقم المرجع</label><input name="ref_no" value="<?= e($filter['ref_no'] ?? '') ?>"></div>
    <div class="form-group"><label>من</label><input type="date" name="from" value="<?= e($filter['from'] ?? '') ?>"></div>
    <div class="form-group"><label>إلى</label><input type="date" name="to" value="<?= e($filter['to'] ?? '') ?>"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary">بحث</button></div>
  </form>
  <div class="table-wrap mt-2">
    <table>
      <thead><tr><th>التاريخ والوقت</th><th>المستخدم</th><th>العملية</th><th>الكيان</th><th>المرجع</th><th>القيمة السابقة</th><th>القيمة الجديدة</th><th>IP</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td class="num"><?= e($l['occurred_at']) ?></td>
          <td><strong><?= e($l['username']) ?></strong></td>
          <td><code><?= e($l['operation']) ?></code></td>
          <td><?= e($l['entity_type']) ?></td>
          <td class="num"><?= e($l['ref_no']) ?></td>
          <td style="max-width:220px;font-size:11.5px;"><?= e($l['old_value'] ?: '—') ?></td>
          <td style="max-width:220px;font-size:11.5px;"><?= e($l['new_value'] ?: '—') ?></td>
          <td class="num"><?= e($l['ip_address']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
