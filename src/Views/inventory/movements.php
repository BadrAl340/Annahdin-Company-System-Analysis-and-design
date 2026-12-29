<?php use App\Domain\MovementType; ?>
<div class="card">
  <div class="card-header"><h2>سجل حركات المخزون (FR-091)</h2></div>
  <form method="get" action="<?= url('/inventory/movements') ?>" class="form-row" style="max-width:360px;">
    <select name="type" onchange="this.form.submit()">
      <option value="">كل أنواع الحركات</option>
      <?php foreach (MovementType::labels() as $k => $lbl): ?>
        <option value="<?= e($k) ?>" <?= ($typeFilter ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <div class="table-wrap mt-2">
    <table>
      <thead><tr><th>التاريخ</th><th>النوع</th><th>المخزن</th><th>الصنف</th><th>التشغيلة</th><th>الكمية</th><th>المرجع</th><th>ملاحظات</th><th>المستخدم</th></tr></thead>
      <tbody>
        <?php foreach ($movements as $m): ?>
        <tr>
          <td class="num"><?= e($m['moved_at']) ?></td>
          <td><span class="badge badge-info"><?= e(MovementType::label($m['movement_type'])) ?></span></td>
          <td><?= e($m['warehouse_name']) ?></td>
          <td><?= e($m['product_name']) ?></td>
          <td class="num"><?= e($m['batch_no']) ?></td>
          <td class="num" style="color:<?= (float)$m['quantity'] < 0 ? 'var(--danger)' : 'var(--success)' ?>;"><strong><?= (float)$m['quantity'] > 0 ? '+' : '' ?><?= qty($m['quantity']) ?></strong></td>
          <td class="num"><?= e($m['ref_doc_no']) ?></td>
          <td><?= e($m['notes']) ?></td>
          <td><?= e($m['username']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
