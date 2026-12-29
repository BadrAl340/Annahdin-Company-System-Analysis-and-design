<?php use App\Domain\CustodyStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>عهدة المحصلين ومتابعة مهلة اليومين (UC-05 / BR-025..030)</h2>
    <div class="actions">
      <a href="<?= url('/custody') ?>" class="btn btn-outline btn-sm">الكل</a>
      <a href="<?= url('/custody?overdue=1') ?>" class="btn btn-danger btn-sm">المتجاوزة للمهلة فقط</a>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>رقم العهدة</th><th>الفاتورة</th><th>العميل</th><th>المحصّل</th><th>تاريخ الإخراج</th><th>آخر موعد للإثبات</th><th>متبقي بالعهدة</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($custodies)): ?>
          <tr><td colspan="9" class="text-muted">لا توجد سجلات عهد مطابقة.</td></tr>
        <?php else: foreach ($custodies as $c): ?>
        <tr style="<?= $c['is_overdue'] ? 'background:#fff1f1;' : '' ?>">
          <td class="num"><strong><?= e($c['custody_no']) ?></strong></td>
          <td class="num"><?= e($c['invoice_no']) ?></td>
          <td><?= e($c['customer_name']) ?></td>
          <td><?= e($c['collector_name']) ?></td>
          <td class="num"><?= e($c['issued_at']) ?></td>
          <td class="num"><?= e($c['proof_deadline']) ?> <?php if ($c['is_overdue']): ?><span class="badge badge-danger">متأخرة!</span><?php endif; ?></td>
          <td class="num"><strong><?= qty($c['outstanding_qty']) ?></strong></td>
          <td><span class="badge <?= $c['status'] === 'PROOF_CONFIRMED' || $c['status'] === 'CLOSED' ? 'badge-success' : ($c['is_overdue'] ? 'badge-danger' : 'badge-warning') ?>"><?= e(CustodyStatus::label($c['status'])) ?></span></td>
          <td><a class="btn btn-primary btn-sm" href="<?= url('/custody/' . $c['custody_id']) ?>">متابعة</a></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
