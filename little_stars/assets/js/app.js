/* LITTLE STARS – سلوك الواجهة (JavaScript خالص بدون مكتبات) */
(function () {
    'use strict';
    const $  = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    /* ---------- التنبيهات ---------- */
    const ICONS = {
        success: '<path d="M20 6L9 17l-5-5"/>',
        error: '<path d="M18 6L6 18M6 6l12 12"/>',
        warning: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
        info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>'
    };
    const TITLES = { success: 'تمت العملية بنجاح', error: 'يوجد خطأ', warning: 'تنبيه', info: 'معلومة' };

    function toast(type, message) {
        const stack = $('#toastStack');
        if (!stack) return;
        const el = document.createElement('div');
        el.className = 'toast ' + type;
        el.innerHTML = '<span class="toast-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' + (ICONS[type] || ICONS.info) + '</svg></span>' +
            '<div class="toast-body"><strong></strong><span></span></div><button class="toast-close" type="button" aria-label="إغلاق">&times;</button>';
        $('.toast-body strong', el).textContent = TITLES[type] || TITLES.info;
        $('.toast-body span', el).textContent = message;     // textContent = آمن من XSS
        stack.appendChild(el);
        const close = () => { el.classList.add('hide'); setTimeout(() => el.remove(), 300); };
        $('.toast-close', el).addEventListener('click', close);
        setTimeout(close, 5500);
    }

    /* ---------- النوافذ ---------- */
    function openModal(id) {
        const m = document.getElementById(id);
        if (!m) return;
        m.classList.add('open'); m.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }
    function closeModal(m) {
        m.classList.remove('open'); m.setAttribute('aria-hidden', 'true');
        if (!$('.modal.open')) document.body.style.overflow = '';
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal.open').forEach(closeModal); });

    document.addEventListener('click', function (e) {
        const closer = e.target.closest('[data-modal-close]');
        if (closer) { const m = closer.closest('.modal'); if (m) closeModal(m); return; }

        const nav = e.target.closest('[data-nav-toggle]');
        if (nav) { $('#navLinks').classList.toggle('open'); return; }

        // نافذة تفاصيل الشخصية
        const card = e.target.closest('[data-detail]');
        if (card) {
            const d = JSON.parse(card.dataset.detail);
            $('#dImg').src = d.image; $('#dImg').alt = d.name;
            $('#dName').textContent = d.name;
            $('#dAge').textContent = d.age;
            $('#dOrder').textContent = d.order;
            $('#dDate').textContent = d.date;
            openModal('detailModal');
        }
    });

    /* ---------- تأكيد الحذف (بديل confirm التقليدي) ---------- */
    let pending = null;
    document.addEventListener('submit', function (e) {
        const f = e.target;
        if (!f.classList || !f.classList.contains('js-confirm') || f.dataset.confirmed === '1') return;
        e.preventDefault();
        pending = f;
        $('#confirmTitle').textContent = f.dataset.confirmTitle || 'تأكيد الحذف';
        $('#confirmText').textContent = f.dataset.confirmText || 'هل أنت متأكد؟';
        openModal('confirmModal');
    });
    const ok = $('#confirmOk');
    if (ok) ok.addEventListener('click', () => { if (pending) { pending.dataset.confirmed = '1'; pending.submit(); } });

    /* ---------- نموذج الشخصية: معاينة الصورة والبطاقة الحية ---------- */
    const form = $('#talentForm');
    if (form) {
        const input = $('#image'), img = $('#imgPreview'), empty = $('#dzEmpty'), badge = $('#dzBadge'), badgeText = $('#dzBadgeText'), zone = $('#dropzone');
        const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], MAX = 3 * 1024 * 1024;
        const original = img.getAttribute('src');

        function setFile(file) {
            if (!file) return false;
            if (!TYPES.includes(file.type)) { toast('error', 'نوع الملف غير مسموح. الصيغ المتاحة: JPG, PNG, WEBP, GIF.'); return false; }
            if (file.size > MAX) { toast('error', 'حجم الصورة أكبر من 3 ميجابايت.'); return false; }
            const r = new FileReader();
            r.onload = ev => {
                img.src = ev.target.result; img.hidden = false; empty.hidden = true; badge.hidden = false;
                badgeText.textContent = file.name + ' — اضغط للتغيير';
            };
            r.readAsDataURL(file);
            return true;
        }
        input.addEventListener('change', () => {
            if (!setFile(input.files[0])) {
                input.value = '';
                if (original) { img.src = original; badgeText.textContent = 'الصورة الحالية — اضغط للاستبدال'; }
                else { img.hidden = true; empty.hidden = false; badge.hidden = true; }
            }
        });
        ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag'); }));
        ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag'); }));
        zone.addEventListener('drop', e => {
            const file = e.dataTransfer.files[0];
            if (!file) return;
            const dt = new DataTransfer(); dt.items.add(file); input.files = dt.files;
            input.dispatchEvent(new Event('change'));
        });

        const ageWord = a => a === 1 ? 'سنة واحدة' : a === 2 ? 'سنتان' : (a >= 3 && a <= 10) ? a + ' سنوات' : a + ' سنة';
        const sync = () => {
            $('#lcName').textContent = $('#name').value.trim() || 'اسم الشخصية';
            $('#lcOrder').textContent = $('#item_order').value || '—';
            const a = parseInt($('#age').value, 10);
            $('#lcAge').textContent = a > 0 ? ageWord(a) : 'العمر';
        };
        ['name', 'age', 'item_order'].forEach(id => $('#' + id).addEventListener('input', sync));
        sync();

        // تحقق سريع قبل الإرسال (الخادم يتحقق مجدداً دائماً)
        form.addEventListener('submit', e => {
            const errs = [];
            const name = $('#name').value.trim(), age = +$('#age').value, ord = +$('#item_order').value;
            if (name.length < 2) errs.push('اكتب اسماً صحيحاً (حرفان على الأقل).');
            if (!Number.isInteger(age) || age < 1 || age > 18) errs.push('العمر يجب أن يكون بين 1 و18.');
            if (!Number.isInteger(ord) || ord < 1) errs.push('رقم الترتيب يجب أن يكون رقماً صحيحاً موجباً.');
            if (input.required && !input.files.length) errs.push('اختر صورة للشخصية.');
            if (errs.length) { e.preventDefault(); errs.forEach(m => toast('error', m)); }
        });
    }

    /* ---------- عدّاد متحرك للأرقام ---------- */
    $$('[data-count]').forEach(el => {
        const target = parseFloat(el.dataset.count), dec = parseInt(el.dataset.dec || '0', 10);
        if (isNaN(target)) return;
        const t0 = performance.now(), dur = 900;
        const tick = t => {
            const p = Math.min(1, (t - t0) / dur), v = target * (1 - Math.pow(1 - p, 3));
            el.textContent = v.toFixed(dec);
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    document.addEventListener('DOMContentLoaded', () => (window.LS.flashes || []).forEach(f => toast(f.type, f.message)));
    window.LittleStars = { toast };
})();
