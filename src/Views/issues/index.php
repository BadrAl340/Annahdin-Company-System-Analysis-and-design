<div class="card" style="border-right:4px solid var(--accent);">
  <div class="card-header"><h2>فواتير بانتظار التجهيز والصرف من المخزن (UC-04)</h2></div>
  <table>
    <thead><tr><th>رقم الفاتورة</th><th>الطلبية</th><th>العميل</th><th>المحصّل</th><th>الإجمالي</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($pendingInvoices)): ?>
        <tr><td colspan="6" class="text-muted">لا توجد فواتير بانتظار الصرف حالياً.</td></tr>
      <?php else: foreach ($pendingInvoices as $inv): ?>
      <tr>
        <td><strong><?= e($inv['invoice_no']) ?></strong></td>
        <td class="num"><?= e($inv['order_no']) ?></td>
        <td><?= e($inv['customer_name']) ?></td>
        <td><?= e($inv['collector_name']) ?></td>
        <td class="num"><?= money($inv['total_amount']) ?></td>
        <td><a class="btn btn-accent btn-sm" href="<?= url('/issues/prepare/' . $inv['invoice_id']) ?>">تجهيز وصرف (FEFO/FIFO)</a></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-header"><h2>سجل مستندات الصرف المنفذة</h2></div>
  <table>
    <thead><tr><th>رقم الصرف</th><th>الفاتورة</th><th>العميل</th><th>المحصّل</th><th>الاستراتيجية</th><th>تاريخ الصرف</th><th>العهدة</th></tr></thead>
    <tbody>
      <?php foreach ($issues as $is): ?>
      <tr>
        <td><a href="<?= url('/issues/' . $is['issue_id']) ?>"><strong><?= e($is['issue_no']) ?></strong></a></td>
        <td class="num"><?= e($is['invoice_no']) ?></td>
        <td><?= e($is['customer_name']) ?></td>
        <td><?= e($is['collector_name']) ?></td>
        <td><span class="badge badge-info"><?= e($is['strategy_used']) ?></span></td>
        <td class="num"><?= e($is['issued_at']) ?></td>
        <td><?php if (!empty($is['custody_id'])): ?><a href="<?= url('/custody/' . $is['custody_id']) ?>"><?= e($is['custody_no']) ?></a><?php else: ?>—<?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
