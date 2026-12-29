<?php use App\Domain\InvoiceStatus; ?>
<?php if (!empty($approvedOrders)): ?>
<div class="card" style="border-right:4px solid var(--accent);">
  <div class="card-header"><h2>طلبات معتمدة جاهزة لإصدار الفواتير (UC-03)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم الطلبية</th><th>العميل</th><th>المحصّل</th><th>الإجمالي التقديري</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($approvedOrders as $ao): ?>
        <tr>
          <td><a href="<?= url('/orders/' . $ao['order_id']) ?>"><strong><?= e($ao['order_no']) ?></strong></a></td>
          <td><?= e($ao['customer_name']) ?></td>
          <td><?= e($ao['collector_name']) ?></td>
          <td class="num"><?= money($ao['estimated_total']) ?></td>
          <td>
            <form method="post" action="<?= url('/invoices/issue/' . $ao['order_id']) ?>" class="inline-form">
              <?= csrf_field() ?>
              <button class="btn btn-accent btn-sm">إصدار الفاتورة</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2>قائمة الفواتير</h2>
    <div class="actions">
      <a href="<?= url('/invoices') ?>" class="btn btn-outline btn-sm">الكل</a>
      <a href="<?= url('/invoices?unpaid=1') ?>" class="btn btn-outline btn-sm">غير المسددة فقط</a>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>الطلبية</th><th>العميل</th><th>المحصّل</th><th>الإجمالي</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th></tr></thead>
      <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="9" class="text-muted">لا توجد فواتير مسجلة.</td></tr>
        <?php else: foreach ($invoices as $inv): ?>
        <tr>
          <td><a href="<?= url('/invoices/' . $inv['invoice_id']) ?>"><strong><?= e($inv['invoice_no']) ?></strong></a></td>
          <td class="num"><?= e($inv['issued_at']) ?></td>
          <td class="num"><?= e($inv['order_no']) ?></td>
          <td><?= e($inv['customer_name']) ?></td>
          <td><?= e($inv['collector_name']) ?></td>
          <td class="num"><?= money($inv['total_amount']) ?></td>
          <td class="num"><?= money($inv['paid_amount']) ?></td>
          <td class="num"><strong><?= money($inv['remaining_amount']) ?></strong></td>
          <td><span class="badge <?= $inv['status'] === 'CANCELLED' ? 'badge-danger' : ($inv['status'] === 'PROOF_CONFIRMED' ? 'badge-success' : 'badge-warning') ?>"><?= e(InvoiceStatus::label($inv['status'])) ?></span></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
