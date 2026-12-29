<?php use App\Domain\PaymentStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>سند القبض رقم: <?= e($payment['receipt_no']) ?></h2>
    <span class="badge <?= $payment['status'] === 'ALLOCATED' ? 'badge-success' : 'badge-info' ?>"><?= e(PaymentStatus::label($payment['status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>العميل</span><strong><?= e($payment['customer_name']) ?></strong></div>
    <div class="meta-item"><span>المحصّل</span><strong><?= e($payment['collector_name']) ?></strong></div>
    <div class="meta-item"><span>المحاسب المستلم</span><strong><?= e($payment['accountant_name'] ?: 'لم يُستلم بعد') ?></strong></div>
    <div class="meta-item"><span>إجمالي الدفعة</span><strong><?= money($payment['amount']) ?></strong></div>
    <div class="meta-item"><span>المبلغ الموزع</span><strong><?= money($payment['allocated_amount']) ?></strong></div>
    <div class="meta-item"><span>المتبقي للتوزيع / رصيد دائن</span><strong><?= money($payment['unallocated_amount']) ?></strong></div>
  </div>
  <?php if ($payment['status'] === 'COLLECTED' && $authz->hasPermission($currentUser, 'PAYMENT_RECEIVE')): ?>
    <form method="post" action="<?= url('/payments/' . $payment['payment_id'] . '/receive') ?>" class="mt-2" data-confirm="سيتم إثبات استلام المبلغ لدى المحاسب وتحديث حساب العميل وحساب المحصّل ذرياً. متابعة؟">
      <?= csrf_field() ?>
      <button class="btn btn-success">تأكيد استلام المبلغ لدى المحاسب (BR-039)</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($payment['status'] !== 'COLLECTED' && (float)$payment['unallocated_amount'] > 0 && $authz->hasPermission($currentUser, 'PAYMENT_RECEIVE')): ?>
<div class="card">
  <div class="card-header"><h3>توزيع الدفعة على فاتورة أو عدة فواتير (Payment Allocation — BR-035..037)</h3></div>
  <?php if (empty($unpaidInvoices)): ?>
    <p class="text-muted">لا توجد فواتير غير مسددة لهذا العميل — يُحفظ المبلغ المتبقي كرصيد دائن (OPEN-14).</p>
  <?php else: ?>
    <form method="post" action="<?= url('/payments/' . $payment['payment_id'] . '/allocate') ?>">
      <?= csrf_field() ?>
      <table>
        <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>الإجمالي</th><th>المدفوع</th><th>المتبقي</th><th>المبلغ المخصص من هذه الدفعة</th></tr></thead>
        <tbody>
          <?php foreach ($unpaidInvoices as $inv): ?>
          <tr>
            <td><a href="<?= url('/invoices/' . $inv['invoice_id']) ?>"><?= e($inv['invoice_no']) ?></a></td>
            <td class="num"><?= e($inv['issued_at']) ?></td>
            <td class="num"><?= money($inv['total_amount']) ?></td>
            <td class="num"><?= money($inv['paid_amount']) ?></td>
            <td class="num"><strong><?= money($inv['remaining_amount']) ?></strong></td>
            <td style="max-width:160px;">
              <input type="number" step="0.01" min="0" max="<?= e($inv['remaining_amount']) ?>" name="alloc[<?= e($inv['invoice_id']) ?>]" placeholder="0.00">
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="text-muted" style="font-size:12px;">يمنع النظام تخصيص مبلغ أكبر من المتبقي للفاتورة أو أكبر من الرصيد غير الموزع للدّفعة (FR-155).</p>
      <button class="btn btn-primary">تطبيق التوزيع وتحديث الأرصدة</button>
    </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h3>التخصيصات المنفذة لهذه الدفعة</h3></div>
  <table>
    <thead><tr><th>رقم الفاتورة</th><th>تاريخ التخصيص</th><th>المبلغ المخصص</th><th>المتبقي بالفاتورة</th></tr></thead>
    <tbody>
      <?php if (empty($allocations)): ?>
        <tr><td colspan="4" class="text-muted">لم يتم توزيع الدفعة على أي فاتورة بعد.</td></tr>
      <?php else: foreach ($allocations as $a): ?>
      <tr>
        <td><a href="<?= url('/invoices/' . $a['invoice_id']) ?>"><?= e($a['invoice_no']) ?></a></td>
        <td class="num"><?= e($a['allocated_at']) ?></td>
        <td class="num"><strong><?= money($a['allocated_amount']) ?></strong></td>
        <td class="num"><?= money($a['remaining_amount']) ?></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
