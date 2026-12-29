<div class="card">
  <div class="card-header"><h2>تسجيل طلب إرجاع بضاعة (UC-07 — الفاتورة الأصلية لا تتغير BR-056)</h2></div>
  <form method="get" action="<?= url('/returns/create') ?>" class="form-row" style="max-width:520px;">
    <div class="form-group">
      <label>اختر الفاتورة الأصلية أولاً</label>
      <select name="invoice_id" onchange="this.form.submit()">
        <option value="">اختر الفاتورة...</option>
        <?php foreach ($invoices as $inv): ?>
          <option value="<?= e($inv['invoice_id']) ?>" <?= ($selectedInvoice && $selectedInvoice['invoice_id'] === $inv['invoice_id']) ? 'selected' : '' ?>>
            <?= e($inv['invoice_no']) ?> — <?= e($inv['customer_name']) ?> (<?= money($inv['total_amount']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>

  <?php if ($selectedInvoice): ?>
  <form method="post" action="<?= url('/returns') ?>" class="mt-2">
    <?= csrf_field() ?>
    <input type="hidden" name="invoice_id" value="<?= e($selectedInvoice['invoice_id']) ?>">
    <div class="table-wrap">
      <table>
        <thead><tr><th>الصنف</th><th>مباع</th><th>مجاني</th><th>السعر المتفق عليه</th><th>التشغيلة</th><th>الكمية المرتجعة</th></tr></thead>
        <tbody>
          <?php foreach ($invoiceItems as $idx => $ii): ?>
          <tr>
            <td><strong><?= e($ii['product_name']) ?></strong>
              <input type="hidden" name="items[<?= $idx ?>][product_id]" value="<?= e($ii['product_id']) ?>">
            </td>
            <td class="num"><?= (int)$ii['paid_quantity'] ?></td>
            <td class="num"><?= (int)$ii['free_quantity'] ?></td>
            <td class="num"><?= money($ii['unit_price']) ?></td>
            <td>
              <select name="items[<?= $idx ?>][batch_id]">
                <?php foreach ($batches as $b): if ($b['product_id'] === $ii['product_id']): ?>
                  <option value="<?= e($b['batch_id']) ?>"><?= e($b['batch_no']) ?> (<?= e($b['expiry_date']) ?>)</option>
                <?php endif; endforeach; ?>
              </select>
            </td>
            <td style="max-width:120px;"><input type="number" step="0.001" min="0" max="<?= (int)$ii['paid_quantity'] + (int)$ii['free_quantity'] ?>" name="items[<?= $idx ?>][returned_qty]" value="0"></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="form-group mt-2" style="margin-bottom:12px;">
      <label>سبب المرتجع *</label>
      <textarea name="reason" required placeholder="مثال: قرب انتهاء صلاحية، زيادة طلب، تلف أثناء التسليم..."></textarea>
    </div>
    <button class="btn btn-primary">تسجيل طلب المرتجع</button>
  </form>
  <?php endif; ?>
</div>
