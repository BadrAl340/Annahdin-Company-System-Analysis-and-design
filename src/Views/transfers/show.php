<?php use App\Domain\TransferStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>التحويل المخزني: <?= e($transfer['transfer_no']) ?></h2>
    <span class="badge badge-info"><?= e(TransferStatus::label($transfer['status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الفرع المرسل</span><strong><?= e($transfer['from_branch_name']) ?></strong></div>
    <div class="meta-item"><span>الفرع المستلم</span><strong><?= e($transfer['to_branch_name']) ?></strong></div>
    <div class="meta-item"><span>مرجع موافقة الإدارة العامة</span><strong><?= e($transfer['hq_approval_ref'] ?: 'لم تصدر بعد') ?></strong></div>
    <div class="meta-item"><span>مستند الإخراج</span><strong><?= e($transfer['issue_doc_no'] ?: '—') ?></strong></div>
    <div class="meta-item"><span>مستند الإدخال</span><strong><?= e($transfer['receipt_doc_no'] ?: '—') ?></strong></div>
  </div>

  <?php if ($transfer['status'] === 'REQUESTED' && $authz->hasPermission($currentUser, 'TRANSFER_APPROVE')): ?>
    <form method="post" action="<?= url('/transfers/' . $transfer['transfer_id'] . '/hq-approve') ?>" class="form-row mt-2">
      <?= csrf_field() ?>
      <div class="form-group"><label>مرجع/رقم توجيه الإدارة العامة (BR-060)</label><input name="approval_ref" placeholder="HQ-DIR-2026-01"></div>
      <div class="form-group" style="justify-content:flex-end;max-width:240px;"><button class="btn btn-accent">اعتماد الإدارة العامة</button></div>
    </form>
  <?php endif; ?>

  <?php if ($transfer['status'] === 'HQ_APPROVED' && $authz->hasPermission($currentUser, 'TRANSFER_REQUEST')): ?>
    <form method="post" action="<?= url('/transfers/' . $transfer['transfer_id'] . '/issue') ?>" class="mt-2">
      <?= csrf_field() ?><button class="btn btn-primary">إصدار مستند الإخراج من الفرع المرسل (BR-061)</button>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><h3>أصناف التحويل ومطابقة الكميات المرسلة والمستلمة (FR-203/204)</h3></div>
  <?php if (in_array($transfer['status'], ['ISSUED', 'IN_TRANSIT'], true) && $authz->hasPermission($currentUser, 'TRANSFER_REQUEST')): ?>
    <form method="post" action="<?= url('/transfers/' . $transfer['transfer_id'] . '/receive') ?>">
      <?= csrf_field() ?>
      <table>
        <thead><tr><th>الصنف</th><th>التشغيلة</th><th>الكمية المرسلة</th><th>المستلم فعلياً</th><th>التالف</th><th>ملاحظات</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e($it['product_name']) ?></td>
            <td class="num"><?= e($it['batch_no'] ?: 'تلقائي') ?></td>
            <td class="num"><?= qty($it['sent_qty']) ?></td>
            <td style="max-width:120px;"><input type="number" step="0.001" min="0" name="rec[<?= e($it['item_id']) ?>][received_qty]" value="<?= e($it['sent_qty']) ?>"></td>
            <td style="max-width:120px;"><input type="number" step="0.001" min="0" name="rec[<?= e($it['item_id']) ?>][damaged_qty]" value="0"></td>
            <td><input name="rec[<?= e($it['item_id']) ?>][notes]"></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <button class="btn btn-success mt-2">إصدار مستند الإدخال في الفرع المستلم (BR-062)</button>
    </form>
  <?php else: ?>
    <table>
      <thead><tr><th>الصنف</th><th>المرسل</th><th>المستلم</th><th>التالف</th><th>الفرق</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['product_name']) ?></td>
          <td class="num"><?= qty($it['sent_qty']) ?></td>
          <td class="num"><?= qty($it['received_qty']) ?></td>
          <td class="num"><?= qty($it['damaged_qty']) ?></td>
          <td class="num" style="color:<?= (float)$it['difference'] != 0 ? 'var(--danger)' : 'var(--success)' ?>;"><strong><?= qty($it['difference']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
