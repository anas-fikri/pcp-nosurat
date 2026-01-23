-- =====================================================
-- MIGRASI DATABASE NOSURAT - Production ke Development Schema
-- =====================================================
-- BACKUP DATABASE DULU SEBELUM MENJALANKAN!
-- Jalankan query SATU PER SATU untuk memastikan tidak ada error
-- =====================================================

-- STEP 0: BACKUP DATA KE TABEL nosuratbackupdata (JALANKAN INI DULU!)
-- Buat tabel backup dengan struktur yang sama seperti nosurat asli
CREATE TABLE IF NOT EXISTS `nosuratbackupdata` AS SELECT * FROM `nosurat`;

-- Verifikasi jumlah data backup sama dengan original:
-- SELECT COUNT(*) FROM nosurat;
-- SELECT COUNT(*) FROM nosuratbackupdata;

-- STEP 1: Hapus PRIMARY KEY lama (komposit: counter, tahun, departemen)
ALTER TABLE `nosurat` DROP PRIMARY KEY;

-- STEP 2: Tambah kolom id sebagai Primary Key baru
ALTER TABLE `nosurat` 
ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
ADD PRIMARY KEY (`id`);

-- STEP 3: Rename nomor -> number
ALTER TABLE `nosurat` 
CHANGE COLUMN `nomor` `number` VARCHAR(255) NULL;

-- STEP 4a: Disable strict mode - JALANKAN INI DULU SECARA TERPISAH!
SET sql_mode = '';

-- STEP 4b: Update invalid dates ke NULL (menggunakan CAST ke string)
-- JALANKAN SETELAH 4a BERHASIL
UPDATE `nosurat` SET `tanggal` = NULL WHERE CAST(`tanggal` AS CHAR) = '0000-00-00';

-- STEP 4c: Rename tanggal -> letter_date - JALANKAN SETELAH 4b BERHASIL
ALTER TABLE `nosurat` 
CHANGE COLUMN `tanggal` `letter_date` DATE NULL;

-- STEP 5: Ubah tipe departemen ke varchar(100)
ALTER TABLE `nosurat` 
MODIFY COLUMN `departemen` VARCHAR(100) NULL;

-- STEP 6: Rename perihal -> subject
ALTER TABLE `nosurat` 
CHANGE COLUMN `perihal` `subject` TEXT NULL;

-- STEP 7: Tambah to_recipients_legacy
ALTER TABLE `nosurat` 
ADD COLUMN `to_recipients_legacy` TEXT NULL AFTER `kepada`;

-- STEP 8: Tambah uuid
ALTER TABLE `nosurat` 
ADD COLUMN `uuid` CHAR(36) NULL AFTER `status`;

-- STEP 9: Tambah organization_id
ALTER TABLE `nosurat` 
ADD COLUMN `organization_id` INT NULL AFTER `uuid`;

-- STEP 10: Tambah department_id
ALTER TABLE `nosurat` 
ADD COLUMN `department_id` INT NULL AFTER `organization_id`;

-- STEP 11: Tambah branch_id
ALTER TABLE `nosurat` 
ADD COLUMN `branch_id` INT NULL AFTER `department_id`;

-- STEP 12: Tambah letter_type_id
ALTER TABLE `nosurat` 
ADD COLUMN `letter_type_id` INT NULL AFTER `branch_id`;

-- STEP 13: Tambah to_recipients (JSON)
ALTER TABLE `nosurat` 
ADD COLUMN `to_recipients` JSON NULL AFTER `letter_type_id`;

-- STEP 14: Tambah content
ALTER TABLE `nosurat` 
ADD COLUMN `content` LONGTEXT NULL AFTER `to_recipients`;

-- STEP 15: Tambah created_at
ALTER TABLE `nosurat` 
ADD COLUMN `created_at` TIMESTAMP NULL AFTER `content`;

-- STEP 16: Tambah updated_at
ALTER TABLE `nosurat` 
ADD COLUMN `updated_at` TIMESTAMP NULL AFTER `created_at`;

-- STEP 17: Tambah approved_by
ALTER TABLE `nosurat` 
ADD COLUMN `approved_by` BIGINT NULL AFTER `updated_at`;

-- STEP 18: Tambah approved_at
ALTER TABLE `nosurat` 
ADD COLUMN `approved_at` TIMESTAMP NULL AFTER `approved_by`;

-- STEP 19: Tambah metadata (JSON)
ALTER TABLE `nosurat` 
ADD COLUMN `metadata` JSON NULL AFTER `approved_at`;

-- STEP 20: Tambah from_user_id
ALTER TABLE `nosurat` 
ADD COLUMN `from_user_id` INT NULL AFTER `metadata`;

-- STEP 21: Tambah deleted_at (untuk soft delete)
ALTER TABLE `nosurat` 
ADD COLUMN `deleted_at` TIMESTAMP NULL AFTER `from_user_id`;

-- =====================================================
-- MIGRASI DATA dari kolom lama ke kolom baru
-- =====================================================

-- STEP 22: Copy kepada ke to_recipients_legacy
UPDATE `nosurat` SET `to_recipients_legacy` = `kepada` WHERE `kepada` IS NOT NULL;

-- STEP 23: Set created_at dari tanggal_buat
UPDATE `nosurat` SET `created_at` = `tanggal_buat` WHERE `tanggal_buat` IS NOT NULL;

-- STEP 24: Set default organization_id = 1 (sesuaikan dengan ID organisasi Anda)
UPDATE `nosurat` SET `organization_id` = 1 WHERE `organization_id` IS NULL;

-- =====================================================
-- SELESAI - Verifikasi dengan: SHOW CREATE TABLE nosurat;
-- =====================================================
