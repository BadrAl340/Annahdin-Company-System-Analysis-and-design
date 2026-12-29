<?php use App\Domain\TxType; ?>
<div class="card">
  <div class="card-header">
    <h2>كشف حساب: <?= e($ownerName) ?> (<?= e($account['account_code']) ?>)</h2>
    <div class="actions">
      <button onclick="window.print()" class="btn btn-outline btn-sm no-print">طباعة الكشف</button>
      <a href="<?= url('/accounts') ?>" class="btn btn-outline btn-sm no-print">رجوع</a>
    </div>
  </div>
  <div class="meta-grid" style="margin-bottom:14px;">
    <div class="meta-item"><span>نوع الحساب</span><strong><?= $account['account_type'] === 'CUSTOMER' ? 'حساب عميل' : 'حساب محصّل' ?></strong></div>
    <div class="meta-item"><span>الرصيد الحالي</span><strong><?= money($account['balance']) ?></strong></div>
  </div>
  <form method="get" action="<?= url('/accounts/' . $account['account_id'] . '/statement') ?>" class="form-row no-print" style="max-width:520px;">
    <div class="form-group"><label>من</label><input type="date" name="from" value="<?= e($from ?? '') ?>"></div>
    <div class="form-group"><label>إلى</label><input type="date" name="to" value="<?= e($to ?? '') ?>"></div>
    <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary btn-sm">تحديث</button></div>
  </form>
  <div class="table-wrap mt-2">
    <table>
      <thead><tr><th>التاريخ</th><th>نوع الحركة</th><th>المرجع</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد بعد الحركة</th></tr></thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="7" class="text-muted">لا توجد حركات مالية مسجلة.</td></tr>
        <?php else: foreach ($transactions as $t): ?>
        <tr>
          <td class="num"><?= e($t['posted_at']) ?></td>
          <td><?= e(TxType::label($t['tx_type'])) ?></td>
          <td class="num"><?= e($t['ref_doc_no']) ?></td>
          <td><?= e($t['description']) ?></td>
          <td class="num"><?= money($t['debit']) ?></td>
          <td class="num"><?= money($t['credit']) ?></td>
          <td class="num"><strong><?= money($t['balance_after']) ?></strong></td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
