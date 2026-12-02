<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$daftarJurnal = [
    [
        'utama'     => true,
        'judul'     => 'Sistem Pakar Deteksi Penyakit Tipes, DBD, Campak dan Diare dengan Metode Backward Chaining',
        'penulis'   => 'Robi Wariyanto Abdullah, Fendy Prasetyo Nugroho, Kusrini',
        'publikasi' => 'Jurnal INFORMA Politeknik Indonusa Surakarta, Vol. 5, No. 2, Tahun 2019, hal. 45–51 (ISSN: 2442-7942)',
        'metode'    => 'Backward Chaining & Certainty Factor',
        'cakupan'   => '4 penyakit (Tipes, DBD, Campak, Diare) dengan 13 gejala (G1–G13)',
        'ringkasan' => 'Mengatasi kemiripan gejala awal keempat penyakit dengan penelusuran backward chaining (depth-first search) dari hipotesis penyakit dan perhitungan kepastian menggunakan Certainty Factor. Pengujian pada 15 kasus pakar menghasilkan akurasi 86% pada bobot penyakit 0,7 dan meningkat menjadi 93% pada bobot penyakit 0,9.',
        'file'      => 'assets/jurnal/jurnal-1-backward-chaining-abdullah-2019.pdf',
        'doi'       => '',
    ],
    [
        'utama'     => false,
        'judul'     => 'Sistem Pakar Konsultasi Penyakit Diare berbasis Web menggunakan Metode Certainty Factor',
        'penulis'   => 'Rahmawati, Nurwati, Rohminatin',
        'publikasi' => 'Edumatic: Jurnal Pendidikan Informatika, Vol. 8, No. 2, Desember 2024, hal. 379–388 (e-ISSN: 2549-7472)',
        'metode'    => 'Certainty Factor',
        'cakupan'   => '5 jenis diare (Diare Akut, Osmotik, Psikogenik, Kronis, Sekretorik) dengan gejala utama seperti BAB cair/meningkat, perut kembung, kram perut, sensasi terburu-buru saat BAB, demam, mual, pusing, muntah, dan dehidrasi',
        'ringkasan' => 'Dikembangkan dengan model waterfall (PHP & MySQL) untuk membantu konsultasi penyakit diare secara cepat di Praktik Umum dr. Hariyati Wahyuni. Metode Certainty Factor mengolah tingkat keyakinan gejala untuk menentukan jenis diare dan solusi penanganannya, dengan hasil pengujian black box testing seluruh komponen berjalan baik.',
        'file'      => 'assets/jurnal/jurnal-2-certainty-factor-diare-rahmawati-2024.pdf',
        'doi'       => 'https://doi.org/10.29408/edumatic.v8i2.26703',
    ],
    [
        'utama'     => false,
        'judul'     => 'Pengaplikasian Certainty Factor pada Sistem Pakar untuk Mendiagnosa Penyakit Campak Rubella',
        'penulis'   => 'Sitti Zuhriyah, Pujianti Wahyuningsih',
        'publikasi' => 'ILKOM Jurnal Ilmiah, Vol. 11, No. 2, Agustus 2019, hal. 159–166 (p-ISSN: 2087-1716, e-ISSN: 2548-7779)',
        'metode'    => 'Certainty Factor (MB & MD)',
        'cakupan'   => 'Campak Rubella dengan 8 gejala (G001–G008) dan 12 rule diagnosa',
        'ringkasan' => 'Menghitung nilai Measure of Belief (MB) dan Measure of Disbelief (MD) untuk mengklasifikasikan hasil menjadi Bukan Rubella (CF < 0,4), Mungkin Rubella (0,4 ≤ CF < 0,8), atau Rubella (CF ≥ 0,8). Uji coba terhadap 5 pasien menunjukkan hasil diagnosa yang konsisten dengan nilai CF antara 0,2 hingga 1.',
        'file'      => 'assets/jurnal/jurnal-3-certainty-factor-campak-rubella-zuhriyah-2019.pdf',
        'doi'       => 'http://dx.doi.org/10.33096/ilkom.v11i2.441.159-166',
    ],
    [
        'utama'     => false,
        'judul'     => 'Sistem Pakar Diagnosa Penyakit Demam Berdarah Dengue Secara Dini Menggunakan Metode Certainty Factor',
        'penulis'   => 'Evans Fuad, Febby Apri Wenando, M Rey Vannada',
        'publikasi' => 'Jurnal Sistem & Teknologi Informasi Komunikasi, Vol. 6, No. 1, hal. 1–12',
        'metode'    => 'Forward Chaining & Certainty Factor',
        'cakupan'   => 'Demam Berdarah Dengue (DBD) dengan 17 gejala (GJ01–GJ17) dan 3 tingkat keparahan',
        'ringkasan' => 'Mengalikan CF pakar dengan CF pengguna lalu menggabungkannya dengan CF kombinasi untuk menentukan tingkat keparahan Ringan (0–59%), Sedang (60–79%), atau Berat (80–100%) beserta solusi medis. Pada simulasi 7 gejala terpilih diperoleh nilai CF gabungan 0,8732 (87%, kategori Berat).',
        'file'      => 'assets/jurnal/jurnal-4-certainty-factor-dbd-fuad.pdf',
        'doi'       => '',
    ],
    [
        'utama'     => false,
        'judul'     => 'Sistem Pakar Mendiagnosa Penyakit Tipes Menggunakan Metode Forward Chaining',
        'penulis'   => 'Putri Julia Safira, Mahdi, Salahuddin',
        'publikasi' => 'eProceeding of TIK (eProTIK), Vol. 4, No. 2, 24 November 2024, hal. 166–172 (e-ISSN: 2797-9768, p-ISSN: 3031-1454)',
        'metode'    => 'Forward Chaining',
        'cakupan'   => 'Penyakit Tipes dalam 3 tingkatan (Tahap Awal, Ringan, Berat) dengan 30 gejala (G1–G30) dan 15 rule',
        'ringkasan' => 'Menggunakan penalaran maju (IF-THEN) berdasarkan 30 data gejala, 146 kuesioner, dan wawancara dokter spesialis penyakit dalam. Pengujian menunjukkan keberhasilan Black Box 86,21% (25/29) serta 93,33% (28/30), White Box 100%, dan Test With Known Case 100% pada kasus uji pakar.',
        'file'      => 'assets/jurnal/jurnal-5-forward-chaining-tipes-safira-2024.pdf',
        'doi'       => '',
    ],
];

$judul = 'Referensi Jurnal';
$aktif = 'jurnal';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Referensi jurnal</h1>
        <p class="muted">Lima jurnal penelitian sistem pakar yang menjadi rujukan metode dan basis pengetahuan.</p>
    </div>
</div>

<div class="stack">
    <?php foreach ($daftarJurnal as $indeks => $j): ?>
        <article class="card">
            <div class="actions" style="margin-bottom: 10px">
                <span class="kode">Jurnal <?= $indeks + 1 ?></span>
                <span class="badge badge-admin"><?= e($j['metode']) ?></span>
                <?php if ($j['utama']): ?>
                    <span class="badge badge-kuat">Rujukan utama SiPakar</span>
                <?php endif; ?>
            </div>

            <h2><?= e($j['judul']) ?></h2>
            <p class="meta">
                <strong><?= e($j['penulis']) ?></strong><br>
                <?= e($j['publikasi']) ?>
            </p>

            <p><?= e($j['ringkasan']) ?></p>

            <p class="small muted" style="margin-bottom: 12px">
                <strong>Cakupan:</strong> <?= e($j['cakupan']) ?>
            </p>

            <div class="actions">
                <a class="btn btn-primary btn-sm" href="<?= e(url($j['file'])) ?>" target="_blank" rel="noopener noreferrer">
                    Buka PDF
                </a>
                <?php if ($j['doi']): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e($j['doi']) ?>" target="_blank" rel="noopener noreferrer">
                        Buka tautan DOI
                    </a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
