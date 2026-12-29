<?php use App\Domain\StockStatus; ?>
<?php if ($isBranchScoped): ?>
  <div class="alert alert-info">نطاق العرض مقتصر على مخزون فرعك فقط التزاماً بقاعدة عزل الفروع (BR-063).</div>
<?php endif; ?>

<?php if (!empty($nearExpiry)): ?>
<div class="card" style="border-right:4px solid var(--warning);">
  <div class="card-header"><h3>تنبيهات قرب/انتهاء الصلاحية خلال <?= (int)$nearDays ?> يوم (FR-096)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الصنف</th><th>التشغيلة</th><th>المخزن</th><th>تاريخ الانتهاء</th><th>الأيام المتبقية</th><th>الكمية</th></tr></thead>
      <tbody>
        <?php foreach ($nearExpiry as $ne): $dLeft = (int)$ne['days_left']; ?>
        <tr>
          <td><?= e($ne['product_name']) ?></td>
          <td class="num"><?= e($ne['batch_no']) ?></td>
          <td><?= e($ne['warehouse_name']) ?></td>
          <td class="num"><?= e($ne['expiry_date']) ?></td>
          <td><span class="badge <?= $dLeft <= 0 ? 'badge-danger' : 'badge-warning' ?>"><?= $dLeft <= 0 ? 'منتهية الصلاحية (ممنوع الصرف)' : $dLeft . ' يوم' ?></span></td>
          <td class="num"><?= qty($ne['quantity']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>أرصدة المخزون التفصيلية حسب الصنف والتشغيلة والحالة (FR-090)</h2></div>
  <form method="get" action="<?= url('/inventory') ?>" class="form-row">
    <div class="form-group"><input name="q" value="<?= e($filter['q'] ?? '') ?>" placeholder="بحث بالصنف أو الرمز أو رقم التشغيلة..."></div>
    <div class="form-group">
      <select name="status">
        <option value="">كل الحالات</option>
        <?php foreach (StockStatus::labels() as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= ($filter['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="max-width:140px;"><button class="btn btn-primary">تصفية</button></div>
  </form>
  <div class="table-wrap mt-2">
    <table>
      <thead><tr><th>الفرع</th><th>المخزن</th><th>الصنف</th><th>التشغيلة</th><th>الانتهاء</th><th>الحالة</th><th>الكمية</th></tr></thead>
      <tbody>
        <?php foreach ($balances as $b): $expired = (int)$b['days_left'] <= 0; ?>
        <tr>
          <td><?= e($b['branch_name']) ?></td>
          <td><?= e($b['warehouse_name']) ?></td>
          <td><strong><?= e($b['product_name']) ?></strong><br><small class="text-muted"><?= e($b['product_code']) ?></small></td>
          <td class="num"><?= e($b['batch_no']) ?></td>
          <td class="num"><?= e($b['expiry_date']) ?> <?php if ($expired): ?><span class="badge badge-danger">منتهية</span><?php endif; ?></td>
          <td><span class="badge <?= $b['status'] === 'AVAILABLE' ? 'badge-success' : ($b['status'] === 'DAMAGED' ? 'badge-danger' : 'badge-warning') ?>"><?= e(StockStatus::label($b['status'])) ?></span></td>
          <td class="num"><strong><?= qty($b['quantity']) ?></strong> <?= e($b['unit']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
