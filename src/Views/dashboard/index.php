<?php use App\Domain\OrderStatus; ?>
<div class="grid grid-4" style="margin-bottom:18px;">
  <div class="kpi warning">
    <div class="kpi-label">طلبات بانتظار اعتماد المحصّل</div>
    <div class="kpi-val"><?= (int)$stats['pending_orders'] ?></div>
  </div>
  <div class="kpi accent">
    <div class="kpi-label">طلبات معتمدة بانتظار الفوترة</div>
    <div class="kpi-val"><?= (int)$stats['approved_unbilled'] ?></div>
  </div>
  <div class="kpi danger">
    <div class="kpi-label">عهد متجاوزة لمهلة اليومين</div>
    <div class="kpi-val"><?= (int)$stats['overdue_custodies'] ?></div>
  </div>
  <div class="kpi success">
    <div class="kpi-label">إجمالي الفواتير الصادرة</div>
    <div class="kpi-val num"><?= money($stats['invoices_total']) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label">المديونية المتبقية غير المسددة</div>
    <div class="kpi-val num"><?= money($stats['unpaid_total']) ?></div>
  </div>
  <div class="kpi warning">
    <div class="kpi-label">تشغيلات قريبة الانتهاء (90 يوم)</div>
    <div class="kpi-val"><?= (int)$stats['near_expiry'] ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label">مرتجعات قيد المعالجة</div>
    <div class="kpi-val"><?= (int)$stats['pending_returns'] ?></div>
  </div>
  <div class="kpi accent">
    <div class="kpi-label">بونص الدكاترة المستحق</div>
    <div class="kpi-val num"><?= money($stats['due_bonus']) ?></div>
  </div>
</div>

<?php if (!empty($overdueCustodies)): ?>
<div class="alert alert-danger">
  <strong>تنبيه مهلة اليومين (BR-028 / BR-029):</strong>
  يوجد <?= count($overdueCustodies) ?> عهدة تجاوزت مهلة إعادة إثبات استلام العميل! يجب إعادة البضاعة كاملة إلى المخازن.
  <a href="<?= url('/custody?overdue=1') ?>" style="color:var(--danger);font-weight:700;margin-right:8px;">عرض العهد المتأخرة ←</a>
</div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <div class="card-header">
      <h2>آخر الطلبات</h2>
      <?php if ($authz->hasPermission($currentUser, 'ORDER_CREATE')): ?>
        <a href="<?= url('/orders/create') ?>" class="btn btn-primary btn-sm">+ طلبية جديدة</a>
      <?php endif; ?>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>رقم الطلبية</th><th>العميل</th><th>المحصّل</th><th>الإجمالي</th><th>الحالة</th></tr></thead>
        <tbody>
          <?php if (empty($recentOrders)): ?>
            <tr><td colspan="5" class="text-muted">لا توجد طلبيات مسجلة بعد.</td></tr>
          <?php else: foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="<?= url('/orders/' . $o['order_id']) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
              <td><?= e($o['customer_name']) ?></td>
              <td><?= e($o['collector_name']) ?></td>
              <td class="num"><?= money($o['estimated_total']) ?></td>
              <td><span class="badge badge-info"><?= e(OrderStatus::label($o['status'])) ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h2>أحدث التنبيهات التشغيلية</h2></div>
    <?php if (empty($notifications)): ?>
      <p class="text-muted mb-0">لا توجد تنبيهات حالية.</p>
    <?php else: foreach ($notifications as $n): ?>
      <?php $cls = $n['severity'] === 'DANGER' ? 'danger' : ($n['severity'] === 'WARNING' ? 'warning' : ($n['severity'] === 'SUCCESS' ? 'success' : 'info')); ?>
      <div class="alert alert-<?= $cls ?>" style="padding:8px 12px;margin-bottom:8px;">
        <strong><?= e($n['title']) ?>:</strong> <?= e($n['message']) ?>
        <?php if (!empty($n['link_url'])): ?>
          <a href="<?= url($n['link_url']) ?>" style="font-weight:700;margin-right:6px;">فتح</a>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
