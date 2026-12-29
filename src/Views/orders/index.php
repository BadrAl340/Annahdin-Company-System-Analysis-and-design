<?php use App\Domain\OrderStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>طلبات العملاء</h2>
    <div class="actions">
      <?php if ($authz->hasPermission($currentUser, 'ORDER_CREATE')): ?>
        <a href="<?= url('/orders/create') ?>" class="btn btn-primary btn-sm">+ طلبية جديدة (UC-01)</a>
      <?php endif; ?>
    </div>
  </div>
  <form method="get" action="<?= url('/orders') ?>" class="form-row" style="max-width:420px;">
    <select name="status" onchange="this.form.submit()">
      <option value="">كل الحالات</option>
      <?php foreach (OrderStatus::labels() as $k => $lbl): ?>
        <option value="<?= e($k) ?>" <?= ($statusFilter ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <div class="table-wrap mt-2">
    <table>
      <thead><tr><th>رقم الطلبية</th><th>التاريخ</th><th>العميل</th><th>المندوب</th><th>المحصّل</th><th>الإجمالي التقديري</th><th>الحالة</th><th>الفاتورة</th></tr></thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="8" class="text-muted">لا توجد طلبيات مطابقة.</td></tr>
        <?php else: foreach ($orders as $o): ?>
          <tr>
            <td><a href="<?= url('/orders/' . $o['order_id']) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
            <td class="num"><?= e($o['created_at']) ?></td>
            <td><?= e($o['customer_name']) ?> <?php if ($o['trust_status'] === 'UNTRUSTED'): ?><span class="badge badge-danger">غير موثوق</span><?php endif; ?></td>
            <td><?= e($o['rep_name']) ?></td>
            <td><?= e($o['collector_name']) ?></td>
            <td class="num"><?= money($o['estimated_total']) ?></td>
            <td><span class="badge <?= $o['status'] === 'CANCELLED' ? 'badge-danger' : ($o['status'] === 'APPROVED' || $o['status'] === 'DELIVERED' ? 'badge-success' : 'badge-info') ?>"><?= e(OrderStatus::label($o['status'])) ?></span></td>
            <td><?php if (!empty($o['invoice_id'])): ?><a href="<?= url('/invoices/' . $o['invoice_id']) ?>"><?= e($o['invoice_no']) ?></a><?php else: ?>—<?php endif; ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
