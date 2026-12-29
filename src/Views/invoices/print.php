<?php
use App\Domain\CopyType;
$copies = [
    CopyType::WAREHOUSE,
    CopyType::CUSTOMER,
    CopyType::ARCHIVE,
    CopyType::GENERAL_ADMIN,
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>طباعة الفاتورة <?= e($invoice['invoice_no']) ?></title>
  <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
  <style>
    body { background:#fff; padding:16px; }
    .inv-copy { border:2px solid #0f4c5c; border-radius:8px; padding:18px; margin-bottom:22px; page-break-after:always; }
    .inv-copy:last-child { page-break-after:auto; }
    .copy-badge { background:#e36414; color:#fff; padding:4px 12px; border-radius:4px; font-weight:700; font-size:12px; }
  </style>
</head>
<body>
  <div class="no-print" style="margin-bottom:16px;display:flex;gap:10px;">
    <button onclick="window.print()" class="btn btn-primary">طباعة النسخ الأربع الآن</button>
    <a href="<?= url('/invoices/' . $invoice['invoice_id']) ?>" class="btn btn-outline">رجوع للفاتورة</a>
  </div>
  <?php foreach ($copies as $cp): ?>
  <div class="inv-copy">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #0f4c5c;padding-bottom:10px;margin-bottom:12px;">
      <div>
        <h2 style="margin:0;color:#0f4c5c;">شركة النهدين لتوزيع الأدوية</h2>
        <div style="font-size:12px;color:#555;"><?= e($invoice['branch_name']) ?> | فاتورة مبيعات رقم: <strong><?= e($invoice['invoice_no']) ?></strong></div>
      </div>
      <span class="copy-badge"><?= e(CopyType::label($cp)) ?></span>
    </div>
    <div class="meta-grid" style="margin-bottom:12px;">
      <div class="meta-item"><span>العميل</span><strong><?= e($invoice['customer_name']) ?> (<?= e($invoice['customer_code']) ?>)</strong></div>
      <div class="meta-item"><span>المحصّل</span><strong><?= e($invoice['collector_name']) ?></strong></div>
      <div class="meta-item"><span>المندوب</span><strong><?= e($invoice['rep_name']) ?></strong></div>
      <div class="meta-item"><span>التاريخ</span><strong><?= e($invoice['issued_at']) ?></strong></div>
    </div>
    <table>
      <thead><tr><th>الرمز</th><th>الصنف</th><th>كمية مباعة</th><th>إضافي مجاني (30%)</th><th>السعر</th><th>الإجمالي</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['product_code']) ?></td>
          <td><?= e($it['product_name']) ?></td>
          <td class="num"><?= (int)$it['paid_quantity'] ?></td>
          <td class="num"><?= (int)$it['free_quantity'] ?></td>
          <td class="num"><?= money($it['unit_price']) ?></td>
          <td class="num"><?= money($it['line_total']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div style="display:flex;justify-content:space-between;margin-top:14px;font-size:15px;">
      <div>توقيع المستلم (إثبات الاستلام): _______________________</div>
      <div><strong>إجمالي الفاتورة: <?= money($invoice['total_amount']) ?></strong></div>
    </div>
  </div>
  <?php endforeach; ?>
</body>
</html>
