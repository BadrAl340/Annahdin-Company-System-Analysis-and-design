<?php use App\Domain\TransferStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>طلب تحويل بضاعة بين الفروع (UC-10 — يشترط موافقة الإدارة العامة BR-060)</h2>
    <button type="button" class="btn btn-outline btn-sm" data-add-row="trf-rows">+ إضافة صنف</button>
  </div>
  <form method="post" action="<?= url('/transfers') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>الفرع المرسل *</label>
        <select name="from_branch_id" required>
          <?php foreach ($branches as $b): if (!$b['is_hq']): ?>
            <option value="<?= e($b['branch_id']) ?>"><?= e($b['name']) ?></option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>الفرع المستلم *</label>
        <select name="to_branch_id" required>
          <?php foreach ($branches as $b): if (!$b['is_hq']): ?>
            <option value="<?= e($b['branch_id']) ?>"><?= e($b['name']) ?></option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>ملاحظات</label><input name="notes"></div>
    </div>
    <div id="trf-rows">
      <div class="dyn-row form-row" style="align-items:end;">
        <div class="form-group"><label>الصنف</label>
          <select name="product_id[]" required>
            <?php foreach ($products as $p): ?>
              <option value="<?= e($p['product_id']) ?>"><?= e($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>التشغيلة (اختياري)</label>
          <select name="batch_id[]">
            <option value="">— تلقائي —</option>
            <?php foreach ($batches as $b): ?>
              <option value="<?= e($b['batch_id']) ?>"><?= e($b['product_name']) ?> — <?= e($b['batch_no']) ?> (<?= e($b['expiry_date']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>الكمية</label><input name="sent_qty[]" type="number" step="0.001" min="1" required></div>
        <div class="form-group" style="max-width:70px;"><button type="button" class="btn btn-danger btn-sm" data-remove-row>حذف</button></div>
      </div>
    </div>
    <button class="btn btn-primary mt-2">إنشاء طلب التحويل</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>سجل التحويلات بين الفروع</h2></div>
  <table>
    <thead><tr><th>رقم التحويل</th><th>من</th><th>إلى</th><th>موافقة HQ</th><th>مستند إخراج</th><th>مستند إدخال</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($transfers)): ?>
        <tr><td colspan="8" class="text-muted">لا توجد تحويلات مسجلة.</td></tr>
      <?php else: foreach ($transfers as $t): ?>
      <tr>
        <td class="num"><strong><?= e($t['transfer_no']) ?></strong></td>
        <td><?= e($t['from_branch_name']) ?></td>
        <td><?= e($t['to_branch_name']) ?></td>
        <td class="num"><?= e($t['hq_approval_ref'] ?: 'بانتظار') ?></td>
        <td class="num"><?= e($t['issue_doc_no'] ?: '—') ?></td>
        <td class="num"><?= e($t['receipt_doc_no'] ?: '—') ?></td>
        <td><span class="badge <?= $t['status'] === 'RECEIVED' ? 'badge-success' : ($t['status'] === 'RECEIVED_WITH_DIFFERENCES' ? 'badge-danger' : 'badge-warning') ?>"><?= e(TransferStatus::label($t['status'])) ?></span></td>
        <td><a class="btn btn-outline btn-sm" href="<?= url('/transfers/' . $t['transfer_id']) ?>">متابعة</a></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
