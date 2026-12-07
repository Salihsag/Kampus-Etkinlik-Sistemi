document.addEventListener('DOMContentLoaded', function () {

    /* ---- Mobil menü ---- */
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    /* ---- Form doğrulama (data-validate özelliği olan formlar) ---- */
    var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function setError(input, message) {
        clearError(input);
        input.classList.add('invalid');
        var p = document.createElement('div');
        p.className = 'field-error';
        p.textContent = message;
        input.insertAdjacentElement('afterend', p);
    }
    function clearError(input) {
        input.classList.remove('invalid');
        var next = input.nextElementSibling;
        if (next && next.classList.contains('field-error')) next.remove();
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('input', function (e) { clearError(e.target); });

        form.addEventListener('submit', function (event) {
            var ok = true;
            var get = function (n) { return form.querySelector('[name="' + n + '"]'); };
            var fail = function (el, msg) { if (el) { setError(el, msg); } ok = false; };

            var name = get('name'), email = get('email'), pass = get('password'),
                pass2 = get('password_confirm'), msg = get('message');

            if (name && name.value.trim().length < 3) fail(name, 'Ad soyad en az 3 karakter olmalıdır.');
            if (email && !emailRe.test(email.value.trim())) fail(email, 'Geçerli bir e-posta adresi girin. (örn. isim@kmu.edu.tr)');
            if (pass && form.hasAttribute('data-register') && pass.value.length < 5) fail(pass, 'Şifre en az 5 karakter olmalıdır.');
            if (pass && !form.hasAttribute('data-register') && pass.value === '') fail(pass, 'Şifrenizi girin.');
            if (pass && pass2 && pass.value !== pass2.value) fail(pass2, 'Şifreler eşleşmiyor.');
            if (msg && msg.value.trim().length < 10) fail(msg, 'Mesaj en az 10 karakter olmalıdır.');

            if (!ok) {
                event.preventDefault();
                var first = form.querySelector('.invalid');
                if (first) first.focus();
            }
        });
    });

    /* ---- Silme / iptal onayı (data-confirm) ---- */
    document.querySelectorAll('a[data-confirm], button[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    /* ---- QR kod penceresi (profilim) ---- */
    var dlg = document.getElementById('qrDialog');
    if (dlg) {
        document.querySelectorAll('.js-qr').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var box = document.getElementById('qrBox');
                box.innerHTML = '';
                document.getElementById('qrTitle').textContent = btn.getAttribute('data-title');
                document.getElementById('qrUrl').textContent = btn.getAttribute('data-url');
                if (window.QRCode) {
                    new QRCode(box, { text: btn.getAttribute('data-url'), width: 220, height: 220 });
                } else {
                    box.textContent = 'QR kütüphanesi yüklenemedi (internet gerekli). Aşağıdaki kodu görevliye gösterin.';
                }
                dlg.showModal();
            });
        });
        document.getElementById('qrClose').addEventListener('click', function () { dlg.close(); });
    }
});
