<?php use App\Domain\SupplyStatus; ?>
<?php if ($authz->hasPermission($currentUser, 'SUPPLY_CREATE')): ?>
<div class="card">
  <div class="card-header">
    <h2>إنشاء طلب إمداد جديد من الإدارة العامة (UC-09)</h2>
    <button type="button" class="btn btn-outline btn-sm" data-add-row="supply-rows">+ إضافة صنف</button>
  </div>
  <form method="post" action="<?= url('/supply') ?>">
    <?= csrf_field() ?>
    <div id="supply-rows">
      <div class="dyn-row form-row" style="align-items:end;">
        <div class="form-group" style="grid-column:span 2;"><label>الصنف</label>
          <select name="product_id[]" required>
            <?php foreach ($products as $p): ?>
              <option value="<?= e($p['product_id']) ?>"><?= e($p['name']) ?> (متاح حالياً: <?= qty($p['available_qty']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>الكمية المطلوبة</label><input name="qty[]" type="number" step="0.001" min="1" required></div>
        <div class="form-group"><label>السبب</label><input name="item_reason[]" placeholder="نفاد رصيد / زيادة طلب"></div>
        <div class="form-group" style="max-width:70px;"><button type="button" class="btn btn-danger btn-sm" data-remove-row>حذف</button></div>
      </div>
    </div>
    <div class="form-group mt-2" style="margin-bottom:12px;"><label>ملاحظة عامة</label><input name="reason"></div>
    <div class="actions">
      <button type="submit" name="submit_now" value="1" class="btn btn-primary">حفظ ورفع لمدير الفرع</button>
      <button type="submit" name="submit_now" value="0" class="btn btn-outline">حفظ كمسودة</button>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h2>طلبات الإمداد</h2></div>
  <table>
    <thead><tr><th>رقم الطلب</th><th>الفرع</th><th>الطالب</th><th>التاريخ</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($requests)): ?>
        <tr><td colspan="6" class="text-muted">لا توجد طلبات إمداد مسجلة.</td></tr>
      <?php else: foreach ($requests as $sr): ?>
      <tr>
        <td class="num"><strong><?= e($sr['request_no']) ?></strong></td>
        <td><?= e($sr['branch_name']) ?></td>
        <td><?= e($sr['requested_by_name']) ?></td>
        <td class="num"><?= e($sr['created_at']) ?></td>
        <td><span class="badge <?= in_array($sr['status'], ['ACCEPTED','RECEIVED'], true) ? 'badge-success' : (strpos($sr['status'], 'REJECTED') !== false ? 'badge-danger' : 'badge-warning') ?>"><?= e(SupplyStatus::label($sr['status'])) ?></span></td>
        <td><a class="btn btn-outline btn-sm" href="<?= url('/supply/' . $sr['request_id']) ?>">متابعة</a></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
