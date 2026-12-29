<div class="card" style="max-width:520px;">
  <div class="card-header"><h2>تغيير كلمة المرور (FR-008)</h2></div>
  <p class="text-muted mt-0">يجب أن لا تقل عن 8 أحرف وتحتوي على حرف كبير وحرف صغير ورقم على الأقل.</p>
  <form method="post" action="<?= url('/change-password') ?>">
    <?= csrf_field() ?>
    <div class="form-group" style="margin-bottom:12px;">
      <label>كلمة المرور الحالية</label>
      <input type="password" name="old_password" required>
    </div>
    <div class="form-group" style="margin-bottom:12px;">
      <label>كلمة المرور الجديدة</label>
      <input type="password" name="new_password" required>
    </div>
    <div class="form-group" style="margin-bottom:16px;">
      <label>تأكيد كلمة المرور الجديدة</label>
      <input type="password" name="confirm_password" required>
    </div>
    <button type="submit" class="btn btn-primary">حفظ كلمة المرور الجديدة</button>
  </form>
</div>
