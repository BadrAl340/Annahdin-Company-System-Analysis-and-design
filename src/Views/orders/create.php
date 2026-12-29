<div class="card">
  <div class="card-header">
    <h2>إنشاء طلبية عميل جديدة (UC-01)</h2>
    <span class="badge badge-info">نسبة البضاعة الإضافية الحالية: <?= round($freeGoodsRate * 100) ?>% لكل صنف (<?= e($freeGoodsRounding) ?>)</span>
  </div>
  <form method="post" action="<?= url('/orders') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group">
        <label>العميل *</label>
        <select name="customer_id" required>
          <option value="">اختر العميل...</option>
          <?php foreach ($customers as $c): ?>
            <option value="<?= e($c['customer_id']) ?>"><?= e($c['name']) ?> (<?= e($c['code']) ?>) <?= $c['trust_status'] === 'UNTRUSTED' ? '— [غير موثوق]' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>المحصّل المسؤول عن الطلبية * (FR-025)</label>
        <select name="collector_id" required>
          <option value="">اختر المحصّل...</option>
          <?php foreach ($collectors as $col): ?>
            <option value="<?= e($col['employee_id']) ?>"><?= e($col['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>الدكتور المرتبط بالبونص 10% (اختياري)</label>
        <select name="doctor_id">
          <option value="">— بدون دكتور —</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= e($d['doctor_id']) ?>"><?= e($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if (!$currentUser->branchId): ?>
      <div class="form-group">
        <label>الفرع</label>
        <select name="branch_id">
          <?php foreach ($branches as $b): if (!$b['is_hq']): ?>
            <option value="<?= e($b['branch_id']) ?>"><?= e($b['name']) ?></option>
          <?php endif; endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </div>

    <div class="card-header" style="margin-top:16px;">
      <h3>الأصناف المطلوبة</h3>
      <button type="button" class="btn btn-outline btn-sm" data-add-row="order-items-rows">+ إضافة صنف</button>
    </div>

    <div id="order-items-rows" data-rate="<?= e($freeGoodsRate) ?>" data-rounding="<?= e($freeGoodsRounding) ?>">
      <div class="dyn-row form-row" style="align-items:end;border-bottom:1px dashed var(--border);padding-bottom:10px;">
        <div class="form-group" style="grid-column:span 2;">
          <label>الصنف الدوائي</label>
          <select name="product_id[]" required>
            <option value="">اختر الصنف...</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= e($p['product_id']) ?>" data-price="<?= e($p['unit_price']) ?>" data-pack="<?= (int)$p['pack_size'] ?>">
                <?= e($p['name']) ?> — (السعر: <?= money($p['unit_price']) ?> | المتاح: <?= qty($p['available_qty']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>الكمية المطلوبة</label>
          <input name="qty[]" type="number" min="1" required placeholder="مثال: 10">
        </div>
        <div class="meta-item" style="padding:6px 10px;">
          <span>مجاني متوقع (30%)</span>
          <strong class="free-preview">0</strong>
        </div>
        <div class="meta-item" style="padding:6px 10px;">
          <span>قيمة السطر</span>
          <strong class="line-preview">0.00</strong>
        </div>
        <div class="form-group" style="max-width:70px;">
          <button type="button" class="btn btn-danger btn-sm" data-remove-row>حذف</button>
        </div>
      </div>
    </div>

    <div class="alert alert-info mt-2" style="display:flex;justify-content:space-between;align-items:center;">
      <span>الإجمالي التقديري للطلبية (لا تُحتسب الكمية المجانية مالياً — BR-021):</span>
      <strong style="font-size:18px;" id="order-grand-total">0.00</strong>
    </div>

    <div class="form-group" style="margin-bottom:14px;">
      <label>ملاحظات</label>
      <textarea name="notes" placeholder="أي ملاحظات تخص الطلبية أو التسليم..."></textarea>
    </div>

    <div class="actions">
      <button type="submit" name="submit_now" value="1" class="btn btn-primary">حفظ وإرسال للمحصّل (إقفال التعديل BR-003)</button>
      <button type="submit" name="submit_now" value="0" class="btn btn-outline">حفظ كمسودة</button>
      <a href="<?= url('/orders') ?>" class="btn btn-outline">إلغاء</a>
    </div>
  </form>
</div>
