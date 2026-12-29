<div class="card">
  <div class="card-header">
    <h2>تجهيز وصرف الفاتورة: <?= e($invoice['invoice_no']) ?> (UC-04)</h2>
    <span class="badge badge-info">استراتيجية اختيار التشغيلات الحالية: <?= e($proposal['strategy']) ?></span>
  </div>
  <p class="text-muted mt-0">تم استبعاد التشغيلات منتهية الصلاحية تلقائياً (FR-097)، وتشمل الكميات المطلوبة (المباعة + المجانية 30% — BR-022). عند الاعتماد ستُفتح عهدة المحصّل وتبدأ مهلة اليومين لإثبات الاستلام (BR-028).</p>

  <form method="post" action="<?= url('/issues/confirm/' . $invoice['invoice_id']) ?>" data-confirm="سيتم خصم الكميات من المخزون وفتح عهدة المحصّل وقيد القيمة في حسابه. هل تريد المتابعة؟">
    <?= csrf_field() ?>
    <input type="hidden" name="warehouse_id" value="<?= e($selectedWarehouseId) ?>">
    <div class="table-wrap">
      <table>
        <thead><tr><th>الصنف</th><th>مباع</th><th>مجاني (30%)</th><th>الإجمالي المطلوب</th><th>التشغيلة المقترحة (<?= e($proposal['strategy']) ?>)</th><th>الصلاحية</th><th>الكمية المجهزة</th><th>ملاحظة نقص</th></tr></thead>
        <tbody>
          <?php $idx = 0; foreach ($proposal['items'] as $pi): ?>
            <?php if (empty($pi['selected_batches'])): ?>
              <tr>
                <td><strong><?= e($pi['product_name']) ?></strong></td>
                <td class="num"><?= $pi['paid_qty'] ?></td>
                <td class="num"><?= $pi['free_qty'] ?></td>
                <td class="num"><?= $pi['total_needed'] ?></td>
                <td colspan="4"><span class="badge badge-danger">لا يوجد رصيد صالح متاح في هذا المخزن!</span></td>
              </tr>
            <?php else: foreach ($pi['selected_batches'] as $sb): ?>
              <tr>
                <td><strong><?= e($pi['product_name']) ?></strong>
                  <input type="hidden" name="rows[<?= $idx ?>][product_id]" value="<?= e($pi['product_id']) ?>">
                  <input type="hidden" name="rows[<?= $idx ?>][batch_id]" value="<?= e($sb['batch_id']) ?>">
                  <input type="hidden" name="rows[<?= $idx ?>][requested_qty]" value="<?= e($pi['paid_qty']) ?>">
                  <input type="hidden" name="rows[<?= $idx ?>][free_qty]" value="<?= e($pi['free_qty']) ?>">
                </td>
                <td class="num"><?= $pi['paid_qty'] ?></td>
                <td class="num"><?= $pi['free_qty'] ?></td>
                <td class="num"><strong><?= $pi['total_needed'] ?></strong></td>
                <td class="num"><?= e($sb['batch_no']) ?> (متاح: <?= qty($sb['available_qty']) ?>)</td>
                <td class="num"><?= e($sb['expiry_date']) ?></td>
                <td style="max-width:110px;"><input type="number" step="0.001" min="0" max="<?= e($sb['available_qty']) ?>" name="rows[<?= $idx ?>][prepared_qty]" value="<?= e($sb['allocated_qty']) ?>"></td>
                <td><input name="rows[<?= $idx ?>][shortage_note]" placeholder="<?= $pi['shortage'] > 0 ? 'نقص: ' . $pi['shortage'] : 'اختياري' ?>"></td>
              </tr>
            <?php $idx++; endforeach; endif; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="form-group mt-2" style="margin-bottom:12px;">
      <label>ملاحظات التسليم للمحصّل (<?= e($invoice['collector_name']) ?>)</label>
      <input name="notes" placeholder="أي ملاحظة عند تسليم البضاعة للمحصّل...">
    </div>
    <button type="submit" class="btn btn-success">اعتماد الصرف وتسليم البضاعة للمحصّل (فتح العهدة)</button>
    <a href="<?= url('/issues') ?>" class="btn btn-outline">إلغاء</a>
  </form>
</div>
