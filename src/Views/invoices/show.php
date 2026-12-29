<?php use App\Domain\BonusStatus; use App\Domain\CopyType; use App\Domain\InvoiceStatus; ?>
<div class="card">
  <div class="card-header">
    <h2>الفاتورة رقم: <?= e($invoice['invoice_no']) ?></h2>
    <div class="actions">
      <a class="btn btn-primary btn-sm" target="_blank" href="<?= url('/invoices/' . $invoice['invoice_id'] . '/print') ?>">طباعة النسخ الأربع (FR-061/066)</a>
      <?php if (empty($invoice['issue_id']) && $invoice['status'] === 'ISSUED' && $authz->hasPermission($currentUser, 'STOCK_ISSUE')): ?>
        <a class="btn btn-accent btn-sm" href="<?= url('/issues/prepare/' . $invoice['invoice_id']) ?>">تجهيز وصرف من المخزن (UC-04)</a>
      <?php endif; ?>
      <?php if (!empty($invoice['custody_id'])): ?>
        <a class="btn btn-outline btn-sm" href="<?= url('/custody/' . $invoice['custody_id']) ?>">عرض عهدة المحصّل</a>
      <?php endif; ?>
      <?php if ($authz->hasPermission($currentUser, 'RETURN_REQUEST')): ?>
        <a class="btn btn-warning btn-sm" href="<?= url('/returns/create?invoice_id=' . $invoice['invoice_id']) ?>">تسجيل مرتجع</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>الحالة</span><strong><?= e(InvoiceStatus::label($invoice['status'])) ?></strong></div>
    <div class="meta-item"><span>الطلبية</span><strong><a href="<?= url('/orders/' . $invoice['order_id']) ?>"><?= e($invoice['order_no']) ?></a></strong></div>
    <div class="meta-item"><span>العميل</span><strong><?= e($invoice['customer_name']) ?></strong></div>
    <div class="meta-item"><span>المحصّل</span><strong><?= e($invoice['collector_name']) ?></strong></div>
    <div class="meta-item"><span>الإجمالي</span><strong><?= money($invoice['total_amount']) ?></strong></div>
    <div class="meta-item"><span>المدفوع / المتبقي</span><strong><?= money($invoice['paid_amount']) ?> / <?= money($invoice['remaining_amount']) ?></strong></div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>تفاصيل الأصناف والكمية الإضافية المجانية (BR-018..021)</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الرمز</th><th>الصنف</th><th>الكمية المباعة (المدفوعة)</th><th>البضاعة الإضافية (المجانية)</th><th>الإجمالي الكلي</th><th>سعر الوحدة</th><th>قيمة السطر (المجاني لا يُحتسب)</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td class="num"><?= e($it['product_code']) ?></td>
          <td><?= e($it['product_name']) ?></td>
          <td class="num"><strong><?= (int)$it['paid_quantity'] ?></strong></td>
          <td class="num"><span class="badge badge-success">+<?= (int)$it['free_quantity'] ?> مجاني</span></td>
          <td class="num"><?= (int)$it['paid_quantity'] + (int)$it['free_quantity'] ?></td>
          <td class="num"><?= money($it['unit_price']) ?></td>
          <td class="num"><strong><?= money($it['line_total']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-header"><h3>متابعة نسخ الفاتورة الأربع (FR-061)</h3></div>
    <table>
      <thead><tr><th>النسخة</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($copies as $cp): ?>
        <tr>
          <td><?= e(CopyType::label($cp['copy_type'])) ?></td>
          <td><span class="badge <?= $cp['handed_over'] ? 'badge-success' : 'badge-warning' ?>"><?= $cp['handed_over'] ? 'تم التسليم' : 'بانتظار التسليم' ?></span></td>
          <td>
            <?php if (!$cp['handed_over'] && $authz->hasPermission($currentUser, 'INVOICE_ISSUE')): ?>
              <form method="post" action="<?= url('/invoices/' . $invoice['invoice_id'] . '/copies') ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="copy_id" value="<?= e($cp['copy_id']) ?>">
                <button class="btn btn-outline btn-sm">تأكيد التسليم</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div class="card-header"><h3>مستند البونص النقدي المستقل (BR-014..016)</h3></div>
    <?php if (!$bonus): ?>
      <p class="text-muted">لا يوجد دكتور مرتبط بهذه الفاتورة.</p>
    <?php else: ?>
      <div class="meta-grid">
        <div class="meta-item"><span>رقم المستند</span><strong><?= e($bonus['bonus_no']) ?></strong></div>
        <div class="meta-item"><span>الدكتور</span><strong><?= e($bonus['doctor_name']) ?></strong></div>
        <div class="meta-item"><span>قيمة الاستحقاق (10%)</span><strong><?= money($bonus['amount']) ?></strong></div>
        <div class="meta-item"><span>الحالة</span><strong><?= e(BonusStatus::label($bonus['status'])) ?></strong></div>
      </div>
      <p class="text-muted" style="font-size:12px;">ملاحظة: إصدار مستند البونص لا يعني صرفه نقداً في نفس اليوم — يتم الصرف دورياً من شاشة البونص.</p>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($allocations)): ?>
<div class="card">
  <div class="card-header"><h3>المدفوعات المخصصة لهذه الفاتورة</h3></div>
  <table>
    <thead><tr><th>سند القبض</th><th>التاريخ</th><th>المحصّل</th><th>المبلغ المخصص</th></tr></thead>
    <tbody>
      <?php foreach ($allocations as $a): ?>
      <tr>
        <td><a href="<?= url('/payments/' . $a['payment_id']) ?>"><?= e($a['receipt_no']) ?></a></td>
        <td class="num"><?= e($a['allocated_at']) ?></td>
        <td><?= e($a['collector_name']) ?></td>
        <td class="num"><strong><?= money($a['allocated_amount']) ?></strong></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php if ($invoice['status'] !== 'CANCELLED' && (float)$invoice['paid_amount'] == 0 && $authz->hasPermission($currentUser, 'INVOICE_CANCEL')): ?>
<div class="card">
  <div class="card-header"><h3>إلغاء الفاتورة (صلاحية حساسة — NFR-009 / FR-064)</h3></div>
  <form method="post" action="<?= url('/invoices/' . $invoice['invoice_id'] . '/cancel') ?>" class="form-row" data-confirm="سيتم إلغاء الفاتورة وعكس قيدها مع الاحتفاظ بسجلها التاريخي. هل أنت متأكد؟">
    <?= csrf_field() ?>
    <div class="form-group" style="grid-column:span 2;"><input name="reason" required placeholder="سبب إلغاء الفاتورة..."></div>
    <div class="form-group" style="max-width:180px;"><button class="btn btn-danger">إلغاء الفاتورة</button></div>
  </form>
</div>
<?php endif; ?>
