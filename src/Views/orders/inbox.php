<div class="card">
  <div class="card-header"><h2>صندوق الطلبات الواردة لاعتماد المحصّل (UC-02)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم الطلبية</th><th>وقت الإرسال</th><th>العميل</th><th>الموثوقية</th><th>المندوب</th><th>الإجمالي</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="7" class="text-muted">لا توجد طلبيات بانتظار المراجعة حالياً.</td></tr>
        <?php else: foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_no']) ?></strong></td>
            <td class="num"><?= e($o['submitted_at'] ?: $o['created_at']) ?></td>
            <td><?= e($o['customer_name']) ?></td>
            <td><span class="badge <?= $o['trust_status'] === 'TRUSTED' ? 'badge-success' : 'badge-danger' ?>"><?= $o['trust_status'] === 'TRUSTED' ? 'موثوق' : 'غير موثوق' ?></span></td>
            <td><?= e($o['rep_name']) ?></td>
            <td class="num"><?= money($o['estimated_total']) ?></td>
            <td><a class="btn btn-primary btn-sm" href="<?= url('/orders/' . $o['order_id']) ?>">مراجعة واتخاذ قرار</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
