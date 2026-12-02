-- ============================================================
-- SiPakar - Sistem Pakar Deteksi Penyakit Tipes, DBD, Campak, Diare
-- Basis pengetahuan: Abdullah, Nugroho, dan Kusrini (2019),
-- Jurnal INFORMA Vol. 5 No. 2.
--
-- PERHATIAN: skrip ini MENGHAPUS lalu membuat ulang semua tabel
-- di database sistem_pakar. Jangan impor ulang kalau data di
-- database ini masih ingin disimpan.
--
-- Akun admin awal: username "admin", password "admin123".
-- Segera ganti password setelah login pertama.
-- ============================================================

CREATE DATABASE IF NOT EXISTS sistem_pakar
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistem_pakar;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_diagnosa;
DROP TABLE IF EXISTS diagnosa;
DROP TABLE IF EXISTS `rule`;
DROP TABLE IF EXISTS gejala;
DROP TABLE IF EXISTS penyakit;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Pengguna (admin merangkap pakar, dan pasien)
-- ------------------------------------------------------------
CREATE TABLE users (
  id_user    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(30)  NOT NULL,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('admin', 'pasien') NOT NULL DEFAULT 'pasien',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Penyakit (hipotesis). bobot_penyakit = ambang label hasil.
-- ------------------------------------------------------------
CREATE TABLE penyakit (
  kode_penyakit  VARCHAR(5)   NOT NULL,
  nama_penyakit  VARCHAR(100) NOT NULL,
  bobot_penyakit DECIMAL(3,2) NOT NULL,
  deskripsi      TEXT NULL,
  penanganan     TEXT NULL,
  pencegahan     TEXT NULL,
  PRIMARY KEY (kode_penyakit),
  CONSTRAINT ck_penyakit_bobot CHECK (bobot_penyakit BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Gejala (evidence) beserta teks pertanyaannya.
-- ------------------------------------------------------------
CREATE TABLE gejala (
  kode_gejala VARCHAR(5)   NOT NULL,
  nama_gejala VARCHAR(100) NOT NULL,
  pertanyaan  VARCHAR(255) NOT NULL,
  PRIMARY KEY (kode_gejala)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Rule: penghubung penyakit dan gejala beserta bobot gejala.
-- ------------------------------------------------------------
CREATE TABLE `rule` (
  id_rule       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_penyakit VARCHAR(5)   NOT NULL,
  kode_gejala   VARCHAR(5)   NOT NULL,
  bobot_gejala  DECIMAL(3,2) NOT NULL,
  PRIMARY KEY (id_rule),
  UNIQUE KEY uq_rule_penyakit_gejala (kode_penyakit, kode_gejala),
  KEY idx_rule_gejala (kode_gejala),
  CONSTRAINT ck_rule_bobot CHECK (bobot_gejala BETWEEN 0 AND 1),
  CONSTRAINT fk_rule_penyakit FOREIGN KEY (kode_penyakit)
    REFERENCES penyakit (kode_penyakit) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rule_gejala FOREIGN KEY (kode_gejala)
    REFERENCES gejala (kode_gejala) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Diagnosa. kode_penyakit = hasil utama (NULL jika tidak ada yang
-- cocok, atau jika penyakitnya kemudian dihapus admin).
-- ringkasan = snapshot JSON seluruh peringkat saat diagnosa dibuat,
-- supaya riwayat tidak berubah ketika admin mengubah bobot/rule.
-- ------------------------------------------------------------
CREATE TABLE diagnosa (
  id_diagnosa   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user       INT UNSIGNED NOT NULL,
  kode_penyakit VARCHAR(5)   NULL,
  nilai_cf      DECIMAL(3,2) NOT NULL DEFAULT 0,
  ringkasan     LONGTEXT     NULL,
  tanggal       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_diagnosa),
  KEY idx_diagnosa_user_tanggal (id_user, tanggal),
  KEY idx_diagnosa_penyakit (kode_penyakit),
  CONSTRAINT fk_diagnosa_user FOREIGN KEY (id_user)
    REFERENCES users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_diagnosa_penyakit FOREIGN KEY (kode_penyakit)
    REFERENCES penyakit (kode_penyakit) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Detail diagnosa: semua jawaban (1 = Ya, 0 = Tidak).
-- ------------------------------------------------------------
CREATE TABLE detail_diagnosa (
  id_detail   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_diagnosa INT UNSIGNED NOT NULL,
  kode_gejala VARCHAR(5)   NOT NULL,
  jawaban     TINYINT(1)   NOT NULL,
  PRIMARY KEY (id_detail),
  UNIQUE KEY uq_detail (id_diagnosa, kode_gejala),
  KEY idx_detail_gejala (kode_gejala),
  CONSTRAINT ck_detail_jawaban CHECK (jawaban IN (0, 1)),
  CONSTRAINT fk_detail_diagnosa FOREIGN KEY (id_diagnosa)
    REFERENCES diagnosa (id_diagnosa) ON DELETE CASCADE,
  CONSTRAINT fk_detail_gejala FOREIGN KEY (kode_gejala)
    REFERENCES gejala (kode_gejala) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL
-- ============================================================

-- Password admin123 (hash dari password_hash() PHP)
INSERT INTO users (nama, username, password, role) VALUES
('Administrator', 'admin', '$2y$10$z42I.6w7kg0v4TMfgpzALepQA/dTDQtkqrkx8f9rHG2OM.lan390C', 'admin');

-- Teks penanganan dan pencegahan adalah informasi kesehatan umum.
-- Silakan sesuaikan dengan sumber yang dipakai di laporan.
INSERT INTO penyakit (kode_penyakit, nama_penyakit, bobot_penyakit, deskripsi, penanganan, pencegahan) VALUES
('P1', 'Tipes (Demam Tifoid)', 0.70,
 'Infeksi bakteri Salmonella typhi yang menyebar lewat makanan atau minuman tercemar. Ditandai demam yang naik bertahap, lemas, dan gangguan pencernaan.',
 'Periksa ke dokter untuk memastikan diagnosis dan mendapat antibiotik yang sesuai.\nMinum antibiotik sampai habis sesuai resep, jangan berhenti sendiri.\nIstirahat total (tirah baring) selama masa demam.\nMakan makanan lunak yang mudah dicerna dan minum cukup cairan.\nSegera ke IGD bila muncul nyeri perut hebat, BAB berdarah, atau penurunan kesadaran.',
 'Cuci tangan dengan sabun sebelum makan dan setelah dari toilet.\nMinum air yang sudah dimasak sampai mendidih.\nHindari jajanan yang kebersihannya tidak terjamin.\nCuci bersih sayur dan buah, masak makanan sampai matang.\nPertimbangkan vaksin tifoid sesuai anjuran tenaga kesehatan.'),
('P2', 'Demam Berdarah Dengue (DBD)', 0.70,
 'Infeksi virus dengue yang ditularkan nyamuk Aedes aegypti. Ditandai demam tinggi mendadak, bintik merah pada kulit, mual, dan risiko perdarahan.',
 'Segera periksa ke fasilitas kesehatan untuk cek darah (trombosit dan hematokrit).\nMinum banyak cairan: air putih, oralit, jus, atau sup.\nGunakan parasetamol untuk demam. Hindari aspirin dan ibuprofen.\nIstirahat cukup dan pantau kondisi setiap hari.\nSegera ke IGD bila muncul tanda bahaya: muntah terus, nyeri perut hebat, mimisan atau gusi berdarah, lemas berat, atau tangan kaki dingin.',
 'Lakukan 3M Plus: menguras dan menutup tempat penampungan air, serta mendaur ulang barang bekas.\nGunakan lotion antinyamuk dan kelambu, terutama pagi dan sore hari.\nPasang kawat kasa pada ventilasi rumah.\nIkut kegiatan pemberantasan sarang nyamuk di lingkungan.'),
('P3', 'Campak', 0.70,
 'Penyakit menular akibat virus campak (morbili/rubella) yang menyebar lewat percikan napas. Ditandai demam, ruam kemerahan yang menyebar dari wajah, dan badan lemas.',
 'Periksa ke dokter atau puskesmas untuk memastikan diagnosis.\nIstirahat cukup dan minum banyak cairan.\nKonsumsi makanan bergizi. Vitamin A diberikan sesuai anjuran tenaga kesehatan.\nGunakan obat penurun demam sesuai aturan pakai.\nBatasi kontak dengan orang lain sampai beberapa hari setelah ruam muncul karena campak sangat menular.',
 'Lengkapi imunisasi campak/MR (measles-rubella) sesuai jadwal.\nHindari kontak dekat dengan penderita campak.\nTutup mulut dan hidung saat batuk atau bersin.\nJaga daya tahan tubuh dengan makan bergizi dan istirahat cukup.'),
('P4', 'Diare', 0.70,
 'Buang air besar cair lebih dari tiga kali sehari, sering karena infeksi dari makanan atau minuman tercemar. Bahaya utamanya adalah dehidrasi.',
 'Minum oralit setiap kali habis buang air besar untuk mencegah dehidrasi.\nPada anak, berikan tablet zinc selama 10 hari sesuai anjuran tenaga kesehatan.\nTetap makan dan minum seperti biasa. Bayi tetap diberi ASI.\nSegera ke fasilitas kesehatan bila BAB berdarah, demam tinggi, muntah terus, atau ada tanda dehidrasi berat (mata cekung, sangat lemas, jarang buang air kecil).',
 'Cuci tangan dengan sabun sebelum makan dan setelah dari toilet.\nGunakan air bersih dan masak air minum sampai mendidih.\nSimpan dan olah makanan secara higienis.\nGunakan jamban yang bersih dan sehat.\nBerikan ASI eksklusif pada bayi.');

-- 22 gejala dari 5 jurnal referensi:
-- G1-G10 : gejala umum/tergabung (10 pertanyaan awal)
-- G11-G22: gejala spesifik/pemecah per penyakit (12 pertanyaan lanjutan)
INSERT INTO gejala (kode_gejala, nama_gejala, pertanyaan) VALUES
('G1',  'Demam',                              'Apakah Anda mengalami demam atau demam tinggi?'),
('G2',  'Lemas dan kelelahan',                'Apakah Anda merasa lemas, letih, lesu, atau mudah kelelahan?'),
('G3',  'Nafsu makan menurun',                'Apakah nafsu makan Anda menurun atau hilang?'),
('G4',  'Mual atau muntah',                   'Apakah Anda mengalami mual atau muntah?'),
('G5',  'Sakit kepala atau pusing',           'Apakah Anda mengalami sakit kepala atau pusing?'),
('G6',  'Perut kembung, mules, atau kram',    'Apakah Anda merasakan perut kembung, mules, atau kram perut?'),
('G7',  'Nyeri otot, sendi, atau pegal',      'Apakah Anda merasakan nyeri otot, nyeri sendi, atau badan pegal-pegal?'),
('G8',  'Dehidrasi atau mulut kering',        'Apakah Anda merasa sangat haus, mulut kering, atau jarang buang air kecil?'),
('G9',  'Menggigil atau tidak enak badan',    'Apakah Anda merasa menggigil atau tidak enak badan secara menyeluruh?'),
('G10', 'Berat badan turun atau susah tidur', 'Apakah berat badan Anda menurun atau mengalami susah tidur selama sakit?'),
('G11', 'Tes Widal positif',                  'Apakah hasil pemeriksaan laboratorium (tes Widal) Anda positif? (Jawab Tidak jika belum tes)'),
('G12', 'Lidah berselaput putih',             'Apakah lidah Anda terlihat berselaput putih kotor di bagian tengah?'),
('G13', 'Bibir pecah-pecah atau sembelit',    'Apakah bibir Anda pecah-pecah atau mengalami sembelit (sulit buang air besar)?'),
('G14', 'Bintik merah pada kulit',            'Apakah muncul bintik-bintik merah pada kulit yang tidak hilang saat ditekan?'),
('G15', 'Nyeri belakang bola mata',           'Apakah Anda merasakan nyeri pada bagian belakang bola mata?'),
('G16', 'Perdarahan spontan',                 'Apakah Anda mengalami perdarahan spontan seperti mimisan atau gusi berdarah?'),
('G17', 'Trombosit atau leukosit turun',      'Apakah hasil cek darah menunjukkan trombosit turun, leukosit turun, atau hematokrit naik? (Jawab Tidak jika belum cek)'),
('G18', 'Ruam merah dari wajah ke badan',     'Apakah muncul ruam/warna kulit kemerahan yang bermula dari wajah atau leher lalu menyebar ke badan?'),
('G19', 'Benjolan kelenjar getah bening',     'Apakah muncul benjolan atau pembengkakan di sekitar telinga dan leher?'),
('G20', 'Mata merah berair, pilek, batuk',    'Apakah Anda mengalami mata merah berair disertai pilek, hidung tersumbat, atau batuk?'),
('G21', 'BAB cair dan frekuensi meningkat',   'Apakah frekuensi buang air besar Anda meningkat dengan konsistensi tinja/feses cair?'),
('G22', 'Sensasi terburu-buru saat BAB',      'Apakah Anda merasakan sensasi terburu-buru saat ingin buang air besar atau sering buang angin?');

-- Rule gabungan 5 jurnal. Total bobot gejala tiap penyakit = 1,00.
INSERT INTO `rule` (kode_penyakit, kode_gejala, bobot_gejala) VALUES
-- P1 Tipes (Abdullah 2019, Suarnatha 2022, Safira 2024)
('P1', 'G1',  0.12),
('P1', 'G2',  0.08),
('P1', 'G3',  0.06),
('P1', 'G4',  0.05),
('P1', 'G5',  0.05),
('P1', 'G6',  0.05),
('P1', 'G7',  0.04),
('P1', 'G8',  0.04),
('P1', 'G9',  0.06),
('P1', 'G10', 0.05),
('P1', 'G11', 0.20),
('P1', 'G12', 0.12),
('P1', 'G13', 0.08),
-- P2 DBD (Abdullah 2019, Fuad et al.)
('P2', 'G1',  0.12),
('P2', 'G2',  0.07),
('P2', 'G3',  0.05),
('P2', 'G4',  0.08),
('P2', 'G5',  0.07),
('P2', 'G6',  0.05),
('P2', 'G7',  0.06),
('P2', 'G8',  0.04),
('P2', 'G9',  0.03),
('P2', 'G10', 0.03),
('P2', 'G14', 0.15),
('P2', 'G15', 0.10),
('P2', 'G16', 0.08),
('P2', 'G17', 0.07),
-- P3 Campak (Abdullah 2019, Zuhriyah 2019)
('P3', 'G1',  0.12),
('P3', 'G2',  0.08),
('P3', 'G3',  0.07),
('P3', 'G4',  0.03),
('P3', 'G5',  0.07),
('P3', 'G7',  0.07),
('P3', 'G9',  0.05),
('P3', 'G18', 0.22),
('P3', 'G19', 0.16),
('P3', 'G20', 0.13),
-- P4 Diare (Abdullah 2019, Rahmawati 2024)
('P4', 'G1',  0.06),
('P4', 'G2',  0.08),
('P4', 'G3',  0.05),
('P4', 'G4',  0.08),
('P4', 'G5',  0.05),
('P4', 'G6',  0.12),
('P4', 'G8',  0.10),
('P4', 'G10', 0.04),
('P4', 'G21', 0.24),
('P4', 'G22', 0.18);
