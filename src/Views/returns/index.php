<?php use App\Domain\ReturnStatus; use App\Domain\SettlementMethod; ?>
<div class="card">
  <div class="card-header">
    <h2>إدارة المرتجعات وفحصها وتسويتها (UC-07 / BR-049..056)</h2>
    <?php if ($authz->hasPermission($currentUser, 'RETURN_REQUEST')): ?>
      <a href="<?= url('/returns/create') ?>" class="btn btn-primary btn-sm">+ تسجيل طلب مرتجع</a>
    <?php endif; ?>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم المرتجع</th><th>الفاتورة الأصلية</th><th>العميل</th><th>المحصّل</th><th>الحالة</th><th>القيمة المسوّاة</th><th>التسوية</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($returns)): ?>
          <tr><td colspan="8" class="text-muted">لا توجد مرتجعات مسجلة.</td></tr>
        <?php else: foreach ($returns as $r): ?>
        <tr>
          <td class="num"><strong><?= e($r['return_no']) ?></strong></td>
          <td class="num"><a href="<?= url('/invoices/' . $r['invoice_id']) ?>"><?= e($r['invoice_no']) ?></a></td>
          <td><?= e($r['customer_name']) ?></td>
          <td><?= e($r['collector_name']) ?></td>
          <td><span class="badge <?= $r['status'] === 'SETTLED' ? 'badge-success' : ($r['status'] === 'REJECTED' ? 'badge-danger' : 'badge-warning') ?>"><?= e(ReturnStatus::label($r['status'])) ?></span></td>
          <td class="num"><?= $r['settled_value'] !== null ? money($r['settled_value']) : '—' ?></td>
          <td><?= $r['settlement_method'] ? e(SettlementMethod::label($r['settlement_method'])) : '—' ?></td>
          <td><a class="btn btn-outline btn-sm" href="<?= url('/returns/' . $r['return_id']) ?>">متابعة</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
