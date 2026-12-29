<?php
use App\Domain\HqReportType;
$reportTypes = [
    'sales' => 'المبيعات والفواتير (FR-207)',
    'by_rep' => 'مبيعات المناديب (FR-208)',
    'customer_balances' => 'أرصدة العملاء (FR-210)',
    'collector_balances' => 'أرصدة المحصلين (FR-211)',
    'unpaid' => 'الفواتير غير المسددة والجزئية (FR-212)',
    'multi_alloc' => 'الدفعات الموزعة على عدة فواتير (FR-213)',
    'bonuses' => 'البونص النقدي للدكاترة (FR-214)',
    'free_goods' => 'البضاعة الإضافية 30% (FR-215)',
    'inventory' => 'المخزون والتشغيلات والصلاحية (FR-216)',
    'overdue_custody' => 'الفواتير المتجاوزة لمهلة اليومين (FR-217/218)',
    'returns' => 'المرتجعات وقيمتها المالية (FR-219)',
    'damaged' => 'البضاعة التالفة (FR-220)',
];
?>
<div class="card no-print">
  <div class="card-header"><h2>مركز التقارير ولوحات المتابعة (FR-207..223)</h2></div>
  <form method="get" action="<?= url('/reports') ?>" class="form-row">
    <div class="form-group" style="grid-column:span 2;">
      <label>نوع التقرير</label>
      <select name="type">
        <?php foreach ($reportTypes as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>من تاريخ</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="form-group"><label>إلى تاريخ</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <?php if (!empty($branches)): ?>
    <div class="form-group"><label>الفرع</label>
      <select name="branch_id">
        <option value="">كل الفروع</option>
        <?php foreach ($branches as $b): ?>
          <option value="<?= e($b['branch_id']) ?>" <?= $branchId === $b['branch_id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>
    <div class="form-group" style="justify-content:flex-end;">
      <div class="actions">
        <button class="btn btn-primary">عرض التقرير</button>
        <a class="btn btn-success" href="<?= url('/reports?type=' . urlencode($type) . '&from=' . urlencode($from) . '&to=' . urlencode($to) . '&branch_id=' . urlencode((string)$branchId) . '&export=csv') ?>">تصدير Excel (CSV)</a>
        <button type="button" onclick="window.print()" class="btn btn-outline">طباعة / PDF</button>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2><?= e($report['title']) ?></h2><span class="badge badge-info"><?= count($report['rows']) ?> سجل</span></div>
  <div class="table-wrap">
    <?php if (empty($report['rows'])): ?>
      <p class="text-muted">لا توجد بيانات ضمن معايير التصفية المحددة.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr><?php foreach (array_keys($report['rows'][0]) as $col): ?><th><?= e($col) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
          <?php foreach ($report['rows'] as $row): ?>
            <tr><?php foreach ($row as $val): ?><td><?= e($val) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php if ($authz->hasPermission($currentUser, 'HQ_REPORT_SEND')): ?>
<div class="card no-print">
  <div class="card-header"><h2>إرسال تقرير رسمي إلى الإدارة العامة (بدلاً من WhatsApp — FR-191..197)</h2></div>
  <form method="post" action="<?= url('/reports/hq-send') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>نوع التقرير</label>
        <select name="report_type">
          <?php foreach (HqReportType::labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>من تاريخ</label><input type="date" name="period_start" value="<?= date('Y-m-01') ?>" required></div>
      <div class="form-group"><label>إلى تاريخ</label><input type="date" name="period_end" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-group"><label>مرفقات / صور داعمة</label><input type="file" name="attachments[]" multiple></div>
    </div>
    <div class="form-group" style="margin-bottom:10px;"><label>ملاحظات</label><input name="notes"></div>
    <button class="btn btn-accent">إرسال وحفظ نسخة إلكترونية</button>
  </form>
</div>
<?php endif; ?>

<?php if (!empty($submissions)): ?>
<div class="card">
  <div class="card-header"><h3>أرشيف التقارير المرسلة إلى الإدارة العامة (FR-197)</h3></div>
  <table>
    <thead><tr><th>النوع</th><th>الفرع</th><th>الفترة</th><th>تاريخ الإرسال</th><th>الحالة</th><th>المرسل</th></tr></thead>
    <tbody>
      <?php foreach ($submissions as $s): ?>
      <tr>
        <td><?= e(HqReportType::label($s['report_type'])) ?></td>
        <td><?= e($s['branch_name']) ?></td>
        <td class="num"><?= e($s['period_start']) ?> ← <?= e($s['period_end']) ?></td>
        <td class="num"><?= e($s['sent_at']) ?></td>
        <td><span class="badge badge-success"><?= e($s['delivery_status']) ?></span></td>
        <td><?= e($s['manager_name']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
