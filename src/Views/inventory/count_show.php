<div class="card">
  <div class="card-header">
    <h2>جلسة الجرد: <?= e($count['count_no']) ?> — <?= e($count['warehouse_name']) ?></h2>
    <span class="badge <?= $count['status'] === 'APPROVED' ? 'badge-success' : 'badge-warning' ?>"><?= $count['status'] === 'APPROVED' ? 'معتمد' : 'قيد الجرد' ?></span>
  </div>
  <form method="post" action="<?= url('/inventory/counts/' . $count['count_id']) ?>">
    <?= csrf_field() ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>الصنف</th><th>التشغيلة</th><th>الانتهاء</th><th>الرصيد الدفتري</th><th>الرصيد الفعلي</th><th>الفرق</th></tr></thead>
        <tbody>
          <?php foreach ($lines as $l): ?>
          <tr>
            <td><?= e($l['product_name']) ?></td>
            <td class="num"><?= e($l['batch_no']) ?></td>
            <td class="num"><?= e($l['expiry_date']) ?></td>
            <td class="num"><?= qty($l['book_qty']) ?></td>
            <td style="max-width:130px;">
              <?php if ($count['status'] === 'IN_PROGRESS'): ?>
                <input type="number" step="0.001" min="0" name="actual[<?= e($l['line_id']) ?>]" value="<?= e($l['actual_qty']) ?>">
              <?php else: ?>
                <strong class="num"><?= qty($l['actual_qty']) ?></strong>
              <?php endif; ?>
            </td>
            <td class="num" style="color:<?= (float)$l['difference'] != 0 ? 'var(--danger)' : 'var(--success)' ?>;"><strong><?= qty($l['difference']) ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($count['status'] === 'IN_PROGRESS'): ?>
    <div class="actions mt-2">
      <button type="submit" name="approve" value="0" class="btn btn-outline">حفظ الكميات الفعلية</button>
      <button type="submit" name="approve" value="1" class="btn btn-success">اعتماد الجرد وتسوية الفروقات</button>
    </div>
    <?php endif; ?>
  </form>
</div>
