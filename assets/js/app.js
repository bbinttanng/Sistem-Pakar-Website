// SiPakar - sedikit JavaScript untuk kenyamanan. Semua validasi tetap dilakukan di server.
(function () {
    'use strict';

    // Konfirmasi sebelum aksi berbahaya: <form data-confirm="Pesan">
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Form jawaban diagnosa: kunci tombol setelah ditekan agar jawaban tidak terkirim dua kali.
    document.querySelectorAll('.tanya-jawab').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var dipilih = e.submitter;
            form.querySelectorAll('button').forEach(function (b) {
                // Tombol dinonaktifkan setelah event selesai supaya nilai tombol yang ditekan tetap ikut terkirim.
                setTimeout(function () { b.disabled = true; }, 0);
            });
            if (dipilih) dipilih.classList.add('dikirim');
        });
    });

    // Kelola rule: aktifkan input bobot saat gejala dicentang dan hitung total bobot.
    var formRule = document.getElementById('form-rule');
    if (formRule) {
        var total = document.getElementById('total-bobot');
        var status = document.getElementById('status-bobot');

        var hitung = function () {
            var jumlah = 0;
            formRule.querySelectorAll('.rule-baris').forEach(function (baris) {
                var cek = baris.querySelector('input[type="checkbox"]');
                var bobot = baris.querySelector('input[type="text"]');
                bobot.disabled = !cek.checked;
                bobot.required = cek.checked;
                baris.classList.toggle('aktif', cek.checked);
                if (cek.checked) {
                    var nilai = parseFloat((bobot.value || '0').replace(',', '.'));
                    if (!isNaN(nilai)) jumlah += Math.round(nilai * 100);
                }
            });
            total.textContent = (jumlah / 100).toFixed(2).replace('.', ',');
            var pas = jumlah === 100;
            status.textContent = pas ? 'Total pas 1,00' : 'Disarankan total 1,00';
            status.className = pas ? 'pas' : 'tidak-pas';
        };

        formRule.addEventListener('input', hitung);
        formRule.addEventListener('change', hitung);
        hitung();
    }
})();
