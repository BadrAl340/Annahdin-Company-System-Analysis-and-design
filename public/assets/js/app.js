// public/assets/js/app.js - تحسينات تفاعلية بسيطة بدون أي مكتبات خارجية أو API

document.addEventListener('DOMContentLoaded', function () {
  // إضافة صف جديد في نماذج الطلبات والإمداد والتحويل
  document.querySelectorAll('[data-add-row]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-add-row');
      var container = document.getElementById(targetId);
      if (!container) return;
      var firstRow = container.querySelector('.dyn-row');
      if (!firstRow) return;
      var clone = firstRow.cloneNode(true);
      clone.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
      clone.querySelectorAll('select').forEach(function (sel) { sel.selectedIndex = 0; });
      clone.querySelectorAll('.free-preview, .line-preview').forEach(function (el) { el.textContent = '0'; });
      container.appendChild(clone);
      bindOrderPreview();
    });
  });

  // حذف صف ديناميكي
  document.addEventListener('click', function (ev) {
    if (ev.target.matches('[data-remove-row]')) {
      var row = ev.target.closest('.dyn-row');
      var container = row ? row.parentElement : null;
      if (container && container.querySelectorAll('.dyn-row').length > 1) {
        row.remove();
        recalcOrderGrandTotal();
      }
    }
  });

  // تأكيد قبل تنفيذ العمليات الحساسة (NFR-030)
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        ev.preventDefault();
      }
    });
  });

  function calcFree(qty, packSize, rate, rounding) {
    var raw = qty * rate;
    if (rounding === 'NEAREST') return Math.round(raw);
    if (rounding === 'CEILING') return Math.ceil(raw);
    if (rounding === 'BY_PACK') {
      var ps = Math.max(1, packSize);
      return Math.floor(raw / ps) * ps;
    }
    return Math.floor(raw);
  }

  function recalcOrderGrandTotal() {
    var grandEl = document.getElementById('order-grand-total');
    if (!grandEl) return;
    var sum = 0;
    document.querySelectorAll('#order-items-rows .dyn-row').forEach(function (row) {
      var sel = row.querySelector('select[name="product_id[]"]');
      var qtyInp = row.querySelector('input[name="qty[]"]');
      if (!sel || !qtyInp) return;
      var opt = sel.options[sel.selectedIndex];
      var price = parseFloat(opt ? opt.getAttribute('data-price') : '0') || 0;
      var qty = parseInt(qtyInp.value || '0', 10) || 0;
      sum += price * qty;
    });
    grandEl.textContent = sum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function bindOrderPreview() {
    var container = document.getElementById('order-items-rows');
    if (!container) return;
    var rate = parseFloat(container.getAttribute('data-rate') || '0.30');
    var rounding = container.getAttribute('data-rounding') || 'FLOOR';

    container.querySelectorAll('.dyn-row').forEach(function (row) {
      var sel = row.querySelector('select[name="product_id[]"]');
      var qtyInp = row.querySelector('input[name="qty[]"]');
      var freeEl = row.querySelector('.free-preview');
      var lineEl = row.querySelector('.line-preview');
      if (!sel || !qtyInp) return;
      var update = function () {
        var opt = sel.options[sel.selectedIndex];
        var price = parseFloat(opt ? opt.getAttribute('data-price') : '0') || 0;
        var pack = parseInt(opt ? opt.getAttribute('data-pack') : '1', 10) || 1;
        var qty = parseInt(qtyInp.value || '0', 10) || 0;
        if (freeEl) freeEl.textContent = calcFree(qty, pack, rate, rounding);
        if (lineEl) lineEl.textContent = (qty * price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        recalcOrderGrandTotal();
      };
      sel.onchange = update;
      qtyInp.oninput = update;
    });
  }

  bindOrderPreview();
});
