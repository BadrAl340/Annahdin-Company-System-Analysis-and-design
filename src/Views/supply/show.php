<?php use App\Domain\SupplyStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>طلب الإمداد: <?= e($sr['request_no']) ?></h2>
    <span class="badge badge-info"><?= e(SupplyStatus::label($sr['status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الفرع</span><strong><?= e($sr['branch_name']) ?></strong></div>
    <div class="meta-item"><span>مدير المخازن الطالب</span><strong><?= e($sr['requested_by_name']) ?></strong></div>
    <div class="meta-item"><span>ملاحظات مدير الفرع</span><strong><?= e($sr['branch_notes'] ?: '—') ?></strong></div>
    <div class="meta-item"><span>ملاحظات الإدارة العامة</span><strong><?= e($sr['hq_notes'] ?: '—') ?></strong></div>
  </div>
  <table class="mt-2">
    <thead><tr><th>الصنف</th><th>الكمية المطلوبة</th><th>الوحدة</th><th>السبب</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr><td><?= e($it['product_name']) ?></td><td class="num"><strong><?= qty($it['requested_qty']) ?></strong></td><td><?= e($it['unit']) ?></td><td><?= e($it['reason']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if (in_array($sr['status'], ['DRAFT', 'RETURNED_FOR_EDIT'], true) && $authz->hasPermission($currentUser, 'SUPPLY_CREATE')): ?>
    <form method="post" action="<?= url('/supply/' . $sr['request_id'] . '/submit') ?>" class="mt-2">
      <?= csrf_field() ?><button class="btn btn-primary">رفع إلى مدير الفرع للاعتماد (BR-057)</button>
    </form>
  <?php endif; ?>

  <?php if ($sr['status'] === 'WITH_BRANCH_MANAGER' && $authz->hasPermission($currentUser, 'SUPPLY_BRANCH_DECIDE')): ?>
    <form method="post" action="<?= url('/supply/' . $sr['request_id'] . '/branch-decision') ?>" class="form-row mt-2">
      <?= csrf_field() ?>
      <div class="form-group"><label>قرار مدير الفرع (BR-058)</label>
        <select name="decision"><option value="APPROVE">اعتماد وإرسال للإدارة العامة</option><option value="RETURN">إعادة للتعديل</option><option value="REJECT">رفض</option></select>
      </div>
      <div class="form-group" style="grid-column:span 2;"><label>ملاحظات</label><input name="notes"></div>
      <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-success">تنفيذ القرار</button></div>
    </form>
  <?php endif; ?>

  <?php if ($sr['status'] === 'SENT_TO_HQ' && $authz->hasPermission($currentUser, 'SUPPLY_HQ_DECIDE')): ?>
    <form method="post" action="<?= url('/supply/' . $sr['request_id'] . '/hq-decision') ?>" class="form-row mt-2">
      <?= csrf_field() ?>
      <div class="form-group"><label>قرار الإدارة العامة (BR-059)</label>
        <select name="decision"><option value="ACCEPTED">قبول الطلب</option><option value="REJECTED">رفض الطلب</option></select>
      </div>
      <div class="form-group" style="grid-column:span 2;"><label>ملاحظات الإدارة العامة</label><input name="notes"></div>
      <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-accent">اعتماد قرار الإدارة العامة</button></div>
    </form>
  <?php endif; ?>
</div>
