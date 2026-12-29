<div class="card">
  <div class="card-header">
    <h2>مستند صرف مخزني: <?= e($issue['issue_no']) ?></h2>
    <?php if (!empty($issue['custody_id'])): ?>
      <a class="btn btn-primary btn-sm" href="<?= url('/custody/' . $issue['custody_id']) ?>">عرض عهدة المحصّل <?= e($issue['custody_no']) ?></a>
    <?php endif; ?>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الفاتورة</span><strong><?= e($issue['invoice_no']) ?></strong></div>
    <div class="meta-item"><span>المخزن</span><strong><?= e($issue['warehouse_name']) ?></strong></div>
    <div class="meta-item"><span>المحصّل المستلم</span><strong><?= e($issue['collector_name']) ?></strong></div>
    <div class="meta-item"><span>الاستراتيجية</span><strong><?= e($issue['strategy_used']) ?></strong></div>
    <div class="meta-item"><span>تاريخ الصرف</span><strong><?= e($issue['issued_at']) ?></strong></div>
  </div>
  <table class="mt-2">
    <thead><tr><th>الصنف</th><th>التشغيلة</th><th>الانتهاء</th><th>المصروف فعلياً</th><th>ملاحظات النقص</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['product_name']) ?></td>
        <td class="num"><?= e($it['batch_no']) ?></td>
        <td class="num"><?= e($it['expiry_date']) ?></td>
        <td class="num"><strong><?= qty($it['prepared_qty']) ?></strong></td>
        <td><?= e($it['shortage_note'] ?: '—') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
