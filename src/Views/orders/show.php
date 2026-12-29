<?php use App\Domain\OrderStatus; use App\Domain\TrustStatus; ?>
<?php foreach ($warnings as $w): ?>
  <div class="alert alert-warning"><strong>تحذير مراجعة العميل (FR-054):</strong> <?= e($w) ?> — (يسمح للمحصّل بالاعتماد حتى عند تجاوز المديونية BR-009).</div>
<?php endforeach; ?>

<div class="card">
  <div class="card-header">
    <h2>الطلبية رقم: <?= e($order['order_no']) ?></h2>
    <div class="actions">
      <span class="badge <?= $order['status'] === 'CANCELLED' ? 'badge-danger' : 'badge-info' ?>"><?= e(OrderStatus::label($order['status'])) ?></span>
      <?php if (!empty($order['invoice_id'])): ?>
        <a href="<?= url('/invoices/' . $order['invoice_id']) ?>" class="btn btn-success btn-sm">عرض الفاتورة <?= e($order['invoice_no']) ?></a>
      <?php endif; ?>
    </div>
  </div>
  <div class="meta-grid">
    <div class="meta-item"><span>العميل</span><strong><a href="<?= url('/customers/' . $order['customer_id']) ?>"><?= e($order['customer_name']) ?></a> (<?= e(TrustStatus::label($order['trust_status'])) ?>)</strong></div>
    <div class="meta-item"><span>المندوب</span><strong><?= e($order['rep_name']) ?></strong></div>
    <div class="meta-item"><span>المحصّل المسؤول</span><strong><?= e($order['collector_name']) ?></strong></div>
    <div class="meta-item"><span>الدكتور (بونص 10%)</span><strong><?= e($order['doctor_name'] ?: '—') ?></strong></div>
    <div class="meta-item"><span>الإجمالي التقديري</span><strong><?= money($order['estimated_total']) ?></strong></div>
    <div class="meta-item"><span>وقت الإرسال</span><strong><?= e($order['submitted_at'] ?: 'لم تُرسل بعد') ?></strong></div>
  </div>
  <?php if (!empty($order['reissued_from_order_id'])): ?>
    <div class="alert alert-info mt-2 mb-0">معاد إصدارها من الطلبية الملغاة: <a href="<?= url('/orders/' . $order['reissued_from_order_id']) ?>"><strong><?= e($order['reissued_from_order_no']) ?></strong></a> (BR-012)</div>
  <?php endif; ?>
  <?php if (!empty($order['cancel_reason'])): ?>
    <div class="alert alert-danger mt-2 mb-0"><strong>سبب الإلغاء الموثّق (BR-013):</strong> <?= e($order['cancel_reason']) ?></div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><h3>أصناف الطلبية</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الرمز</th><th>الصنف</th><th>الكمية المدفوعة</th><th>إضافي متوقع (30%)</th><th>سعر الوحدة</th><th>قيمة السطر</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td class="num"><?= e($it['product_code']) ?></td>
          <td><?= e($it['product_name']) ?></td>
          <td class="num"><strong><?= (int)$it['requested_qty'] ?></strong></td>
          <td class="num"><span class="badge badge-success">+<?= (int)$it['estimated_free_qty'] ?> مجاني</span></td>
          <td class="num"><?= money($it['unit_price']) ?></td>
          <td class="num"><?= money((int)$it['requested_qty'] * (float)$it['unit_price']) ?></td>
          <td>
            <?php if ($order['status'] === 'DRAFT' && $authz->hasPermission($currentUser, 'ORDER_CREATE')): ?>
              <form method="post" action="<?= url('/orders/' . $order['order_id'] . '/items/remove') ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= e($it['order_item_id']) ?>">
                <button class="btn btn-danger btn-sm">حذف</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($order['status'] === 'DRAFT' && $authz->hasPermission($currentUser, 'ORDER_CREATE')): ?>
  <form method="post" action="<?= url('/orders/' . $order['order_id'] . '/items') ?>" class="form-row mt-2">
    <?= csrf_field() ?>
    <div class="form-group">
      <select name="product_id" required>
        <?php foreach ($products as $p): ?>
          <option value="<?= e($p['product_id']) ?>"><?= e($p['name']) ?> (<?= money($p['unit_price']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><input name="qty" type="number" min="1" required placeholder="الكمية"></div>
    <div class="form-group"><button class="btn btn-outline" type="submit">+ إضافة صنف للمسودة</button></div>
  </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><h3>الإجراءات المتاحة</h3></div>
  <div class="actions">
    <?php if ($order['status'] === 'DRAFT' && $authz->hasPermission($currentUser, 'ORDER_CREATE')): ?>
      <form method="post" action="<?= url('/orders/' . $order['order_id'] . '/submit') ?>" data-confirm="بعد الإرسال لن تتمكن من تعديل الطلبية (BR-003). هل تريد المتابعة؟">
        <?= csrf_field() ?>
        <button class="btn btn-primary">إرسال الطلبية إلى المحصّل</button>
      </form>
    <?php endif; ?>

    <?php if (in_array($order['status'], ['SUBMITTED', 'UNDER_REVIEW'], true) && $authz->hasPermission($currentUser, 'ORDER_REVIEW')): ?>
      <form method="post" action="<?= url('/orders/' . $order['order_id'] . '/approve') ?>" data-confirm="هل تريد اعتماد هذه الطلبية وتحويلها للمحاسب؟">
        <?= csrf_field() ?>
        <button class="btn btn-success">اعتماد الطلبية (UC-02)</button>
      </form>
    <?php endif; ?>

    <?php if ($order['status'] === 'APPROVED' && empty($order['invoice_id']) && $authz->hasPermission($currentUser, 'INVOICE_ISSUE')): ?>
      <form method="post" action="<?= url('/invoices/issue/' . $order['order_id']) ?>" data-confirm="سيتم إصدار الفاتورة مع 4 نسخ والبضاعة الإضافية (30%) والبونص (10%). هل تريد المتابعة؟">
        <?= csrf_field() ?>
        <button class="btn btn-accent">إصدار الفاتورة الآن (UC-03)</button>
      </form>
    <?php endif; ?>

    <?php if ($order['status'] === 'CANCELLED' && $authz->hasPermission($currentUser, 'ORDER_CREATE')): ?>
      <form method="post" action="<?= url('/orders/' . $order['order_id'] . '/reissue') ?>">
        <?= csrf_field() ?>
        <button class="btn btn-primary">إعادة إصدار كطلبية جديدة (BR-012)</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (in_array($order['status'], ['DRAFT', 'SUBMITTED', 'UNDER_REVIEW'], true) && ($authz->hasPermission($currentUser, 'ORDER_REVIEW') || $authz->hasPermission($currentUser, 'ORDER_CREATE'))): ?>
  <form method="post" action="<?= url('/orders/' . $order['order_id'] . '/cancel') ?>" class="form-row mt-2" data-confirm="الطلبية الملغاة لا يمكن إعادة فتحها أبداً (BR-012). هل أنت متأكد؟">
    <?= csrf_field() ?>
    <div class="form-group" style="grid-column:span 2;">
      <input name="cancel_reason" required placeholder="اكتب سبب الإلغاء الإلزامي (BR-013 / FR-044)...">
    </div>
    <div class="form-group" style="max-width:180px;">
      <button class="btn btn-danger" type="submit">إلغاء الطلبية</button>
    </div>
  </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><h3>السجل التاريخي لتنقلات الحالة (FR-038)</h3></div>
  <table>
    <thead><tr><th>التاريخ والوقت</th><th>من حالة</th><th>إلى حالة</th><th>الملاحظة</th><th>المستخدم</th></tr></thead>
    <tbody>
      <?php foreach ($history as $h): ?>
      <tr>
        <td class="num"><?= e($h['changed_at']) ?></td>
        <td><?= $h['from_status'] ? e(OrderStatus::label($h['from_status'])) : '—' ?></td>
        <td><span class="badge badge-info"><?= e(OrderStatus::label($h['to_status'])) ?></span></td>
        <td><?= e($h['note']) ?></td>
        <td><?= e($h['full_name'] ?: $h['username']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
