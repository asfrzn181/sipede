-- =============================================================================
-- SIPEDE - MIGRASI UPDATE BARU (TANPA INSTALL ULANG)
-- =============================================================================
-- Jalankan file ini pada database yang sudah berjalan.
-- Mencakup perubahan schema + seed terbaru.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

-- 1. Master jabatan DPRD
CREATE TABLE IF NOT EXISTS `jabatan_dprd` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(40) NOT NULL UNIQUE,
  `nama` VARCHAR(120) NOT NULL,
  `kelompok_jabatan` ENUM('KETUA','WAKIL_KETUA','ANGGOTA') NULL,
  `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `jabatan_dprd` (`kode`, `nama`, `kelompok_jabatan`, `urutan`, `is_active`) VALUES
('KETUA_DPRD', 'Ketua DPRD', 'KETUA', 1, 1),
('WAKIL_KETUA_1', 'Wakil Ketua I', 'WAKIL_KETUA', 2, 1),
('WAKIL_KETUA_2', 'Wakil Ketua II', 'WAKIL_KETUA', 3, 1),
('KETUA_KOMISI', 'Ketua Komisi', 'ANGGOTA', 4, 1),
('ANGGOTA_DPRD', 'Anggota DPRD', 'ANGGOTA', 5, 1)
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`), `kelompok_jabatan` = VALUES(`kelompok_jabatan`), `is_active` = 1;

-- 2. Kolom jabatan_dprd_id dan kelompok_jabatan pada penerima
ALTER TABLE `penerima`
  ADD COLUMN IF NOT EXISTS `jabatan_dprd_id` INT UNSIGNED NULL AFTER `jabatan`,
  ADD COLUMN IF NOT EXISTS `kelompok_jabatan` ENUM('KETUA','WAKIL_KETUA','ANGGOTA') NULL AFTER `jabatan_dprd_id`;

-- 3. Tabel pendamping terpisah
CREATE TABLE IF NOT EXISTS `pendamping` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(150) NOT NULL,
  `jabatan` VARCHAR(80) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Kolom pendamping_id pada users
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `pendamping_id` INT UNSIGNED NULL AFTER `penerima_id`;

-- 5. Kolom pendamping_id pada penugasan_pos
ALTER TABLE `penugasan_pos`
  ADD COLUMN IF NOT EXISTS `pendamping_id` INT UNSIGNED NULL AFTER `penerima_id`,
  MODIFY `penerima_id` INT UNSIGNED NULL;

-- 6. Kolom pendamping_id pada kegiatan_peserta dan penerima_id nullable
ALTER TABLE `kegiatan_peserta`
  ADD COLUMN IF NOT EXISTS `pendamping_id` INT UNSIGNED NULL AFTER `penerima_id`,
  MODIFY `penerima_id` INT UNSIGNED NULL;

-- 7. Rename penandatangan Bendahara -> Verifikator
ALTER TABLE `pengaturan_dokumen`
  RENAME COLUMN `bendahara_label` TO `verifikator_label`,
  RENAME COLUMN `bendahara_jabatan` TO `verifikator_jabatan`,
  RENAME COLUMN `bendahara_nama` TO `verifikator_nama`,
  RENAME COLUMN `bendahara_nip` TO `verifikator_nip`,
  RENAME COLUMN `bendahara_pangkat` TO `verifikator_pangkat`;

-- 8. Jenis biaya: sisakan 4 komponen baku
UPDATE `jenis_biaya` SET `is_active` = 0 WHERE `kode` NOT IN ('UANG_HARIAN', 'PENGINAPAN', 'UANG_REPRESENTATIF', 'TRANSPORT');
UPDATE `jenis_biaya` SET `tampil_di_kegiatan` = 1 WHERE `kode` IN ('UANG_HARIAN', 'PENGINAPAN', 'UANG_REPRESENTATIF', 'TRANSPORT');

INSERT INTO `jenis_biaya` (`kode`, `nama`, `satuan`, `tampil_di_kegiatan`, `is_active`) VALUES
('UANG_HARIAN',        'Uang Harian',          'orang/hari', 1, 1),
('PENGINAPAN',         'Uang Penginapan',      'malam',      1, 1),
('UANG_REPRESENTATIF', 'Uang Representatif',   'orang/hari', 1, 1),
('TRANSPORT',          'Uang Transport',       'orang',      1, 1)
ON DUPLICATE KEY UPDATE
  `nama` = VALUES(`nama`),
  `satuan` = VALUES(`satuan`),
  `tampil_di_kegiatan` = VALUES(`tampil_di_kegiatan`),
  `is_active` = 1;

-- 9. Jenis anggaran: sisakan Perjalanan Dinas
UPDATE `jenis_anggaran` SET `is_active` = 0 WHERE `kode` <> 'PERJALANAN_DINAS';
INSERT INTO `jenis_anggaran` (`kode`, `nama`, `keterangan`, `urutan`, `is_active`) VALUES
('PERJALANAN_DINAS', 'Perjalanan Dinas', 'Pagu perjalanan dinas anggota DPRD dan pendamping.', 1, 1)
ON DUPLICATE KEY UPDATE
  `nama` = VALUES(`nama`),
  `keterangan` = VALUES(`keterangan`),
  `is_active` = 1;

-- 10. Permission kegiatan.verify untuk ADMIN
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.kode = 'kegiatan.ajukan'
WHERE r.kode = 'PENDAMPING';

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.kode = 'kegiatan.verify'
WHERE r.kode = 'ADMIN';

-- 11. Hapus permission dashboard & laporan dari PENDAMPING
DELETE rp FROM `role_permissions` rp
JOIN `roles` r ON r.id = rp.role_id
JOIN `permissions` p ON p.id = rp.permission_id
WHERE r.kode = 'PENDAMPING'
  AND p.kode IN ('dashboard.view_own', 'laporan.view_own', 'laporan.export');

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
