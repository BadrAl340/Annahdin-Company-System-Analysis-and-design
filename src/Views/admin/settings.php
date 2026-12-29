<div class="card">
  <div class="card-header"><h2>إعدادات وسياسات العمل القابلة للتعديل (NFR-047 / OPEN-01..OPEN-20)</h2></div>
  <p class="text-muted mt-0">جميع السياسات والقواعد المفتوحة في القسم 12 من وثيقة SRS يمكن ضبطها هنا دون تعديل الكود، وكل تغيير يُسجّل في سجل التدقيق.</p>
  <form method="post" action="<?= url('/admin/settings') ?>">
    <?= csrf_field() ?>
    <table>
      <thead><tr><th>المفتاح</th><th>الوصف</th><th>القيمة</th></tr></thead>
      <tbody>
        <?php foreach ($settings as $s): ?>
        <tr>
          <td><code><?= e($s['setting_key']) ?></code></td>
          <td><?= e($s['description']) ?></td>
          <td style="max-width:220px;"><input name="settings[<?= e($s['setting_key']) ?>]" value="<?= e($s['setting_value']) ?>"></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <button class="btn btn-primary mt-2">حفظ الإعدادات</button>
  </form>
</div>
