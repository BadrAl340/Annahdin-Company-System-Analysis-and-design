<?php use App\Domain\DamageSource; use App\Domain\DamageStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>سجل التالف: <?= e($record['damaged_no']) ?></h2>
    <span class="badge badge-danger"><?= e(DamageStatus::label($record['status'])) ?></span>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الصنف</span><strong><?= e($record['product_name']) ?></strong></div>
    <div class="meta-item"><span>التشغيلة</span><strong><?= e($record['batch_no']) ?></strong></div>
    <div class="meta-item"><span>الكمية المعزولة</span><strong><?= qty($record['quantity']) ?></strong></div>
    <div class="meta-item"><span>المصدر</span><strong><?= e(DamageSource::label($record['source'])) ?></strong></div>
    <div class="meta-item"><span>السبب</span><strong><?= e($record['reason']) ?></strong></div>
  </div>
  <?php if (!empty($photos)): ?>
    <h3 class="mt-2">الصور المرفقة</h3>
    <div class="photo-grid">
      <?php foreach ($photos as $p): ?>
        <a target="_blank" href="<?= url('/' . $p) ?>"><img src="<?= url('/' . $p) ?>" alt="صورة تلف"></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($record['status'] === 'QUARANTINED'): ?>
  <form method="post" action="<?= url('/damaged/' . $record['damaged_id'] . '/decide') ?>" class="form-row mt-2">
    <?= csrf_field() ?>
    <div class="form-group">
      <label>قرار التصرف النهائي (FR-181)</label>
      <select name="status">
        <option value="DISPOSED">إتلاف معتمد</option>
        <option value="RETURNED_TO_SUPPLIER">إعادة للمورد</option>
      </select>
    </div>
    <div class="form-group" style="grid-column:span 2;"><label>تفاصيل القرار</label><input name="final_decision" required placeholder="رقم محضر الإتلاف أو الإعادة"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary">اعتماد القرار</button></div>
  </form>
  <?php else: ?>
    <div class="alert alert-info mt-2 mb-0"><strong>قرار التصرف النهائي:</strong> <?= e($record['final_decision']) ?> (<?= e($record['decided_at']) ?>)</div>
  <?php endif; ?>
</div>
