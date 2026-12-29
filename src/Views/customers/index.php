<?php use App\Domain\CustomerType; use App\Domain\TrustStatus; ?>
<div class="card">
  <div class="card-header"><h2>البحث في العملاء</h2></div>
  <form method="get" action="<?= url('/customers') ?>" class="form-row">
    <div class="form-group">
      <label>اسم العميل أو الرمز أو الهاتف</label>
      <input name="q" value="<?= e($q ?? '') ?>" placeholder="ابحث...">
    </div>
    <div class="form-group">
      <label>التصنيف</label>
      <select name="type">
        <option value="">الكل</option>
        <?php foreach (CustomerType::labels() as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= ($type ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="justify-content:flex-end;">
      <button type="submit" class="btn btn-primary">بحث</button>
    </div>
  </form>
</div>

<?php if ($authz->hasPermission($currentUser, 'CUSTOMER_MANAGE')): ?>
<div class="card">
  <div class="card-header"><h2>تسجيل عميل جديد (FR-011)</h2></div>
  <form method="post" action="<?= url('/customers') ?>">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>رمز العميل (اختياري)</label><input name="code" placeholder="CUS-004"></div>
      <div class="form-group"><label>اسم العميل *</label><input name="name" required></div>
      <div class="form-group"><label>نوع العميل *</label>
        <select name="type" required>
          <?php foreach (CustomerType::labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>المنطقة *</label>
        <select name="region_id" required>
          <?php foreach ($regions as $r): ?>
            <option value="<?= e($r['region_id']) ?>"><?= e($r['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>ربط محصّل أولي</label>
        <select name="collector_id">
          <option value="">— لاحقاً —</option>
          <?php foreach ($collectors as $c): ?>
            <option value="<?= e($c['employee_id']) ?>"><?= e($c['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>الهاتف</label><input name="phone"></div>
      <div class="form-group"><label>العنوان</label><input name="address"></div>
    </div>
    <button type="submit" class="btn btn-primary">حفظ العميل</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>قائمة العملاء (<?= count($customers) ?>)</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الرمز</th><th>الاسم</th><th>النوع</th><th>المنطقة</th><th>المحصلون</th><th>المديونية</th><th>الموثوقية</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
        <tr>
          <td class="num"><?= e($c['code']) ?></td>
          <td><strong><?= e($c['name']) ?></strong></td>
          <td><?= e(CustomerType::label($c['type'])) ?></td>
          <td><?= e($c['region_name']) ?></td>
          <td><?= (int)$c['active_collectors'] ?> محصّل</td>
          <td class="num"><?= money($c['account_balance']) ?></td>
          <td><span class="badge <?= $c['trust_status'] === 'TRUSTED' ? 'badge-success' : 'badge-danger' ?>"><?= e(TrustStatus::label($c['trust_status'])) ?></span></td>
          <td><a class="btn btn-outline btn-sm" href="<?= url('/customers/' . $c['customer_id']) ?>">التفاصيل</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
