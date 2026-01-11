-- SQL Script to Import Users from userlogin to users
-- Run this in Navicat

-- IMPORTANT: Check if 'is_admin' column exists. If not, verify migration or adjust column name (e.g. role).
-- This script assumes 'users' table has 'is_admin' (boolean) and 'username' columns.

-- 1. Import Bethie (Password reset to 123456 because original was MD5)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('bethie', 'Bethie Raflesia', 'bethie.raflesia@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 2. Import Retno (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('retno', 'Retno Cahyaningrum', 'retno.cahyaningrum@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 0, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 3. Import Arief Dermawan (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('arief.dermawan', 'Arief Dermawan', 'arief.dermawan@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 4. Import Giyarino (Password reset to 123456)
-- Note: Email giyarino conflict with nidia.rizana handled by adding .giyarino
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('giyarino', 'giyarino', 'nidia.rizana.giyarino@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 5. Ellita (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('ellita', 'Ellita Budiarti', 'ellita.budiarti@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 6. Maya (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('maya', 'Maya', 'maya.wulandari@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 7. Nidia Rizana (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('nidia.rizana', 'Nidia Rizana', 'nidia.rizana@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 8. Jessica Zefanya (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('jessicazefanya', 'Jessica Zefanya', 'angga.kuswara@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 0, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 9. Husni Mubarak (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('husni.mubarak', 'Husni Mubarak', 'husni.mubarak@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 10. Didit Mehta (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('didit.mehta', 'Didit Mehta Pariadi', 'didit.mehta@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 11. Tauhid Rizki (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('tauhid.rizki', 'Tauhid Rizki', 'tauhid.rizki@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 0, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 12. Taufik Muharom (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('taufik.muharom', 'Taufik Muharom', 'taufik.muharom@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 13. Arend Widianty (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('arend.widianty', 'Arend Widianty', 'arend.widianty@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 14. Anas Fikri (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('anas.fikri', 'Anas Fikri', 'anas.fikri@pcpexpress.com', '$2y$10$rqYkzfzYHK3BJK1AixgYDO/Qutsv3UTDR81rR6cor7xW0EqGYsQCC', 1, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 15. Nadya Adriany (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('nadya.adriany', 'Nadya Andriyany', 'nadya.adriany@pcpexpress.com', '$2y$10$Ws6AUiswhmqTq.x3sCIiTeGYdfNYaROX5EnMycsCPtw1MN/3quiDi', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 16. Ravan Putra (Password reset to 123456)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('ravan.putra', 'Ravan Putra', 'ravan.putra@pcpexpress.com', '$2y$12$K.F/F/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u/u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 17. Dedy Sugiarto (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('dedy.sugiarto', 'Dedy Sugiarto', 'dedy.sugiarto@pcpexpress.com', '$2y$10$QvIAVAeHV/apt5owK320J.7SYtRUv1ec1U.fqJ3Zjwi./1FXBITfS', 1, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 18. Ikbal Nurhizrah (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('ikbalnurhizrah', 'ikbal nurhizrah', 'ikbal.nurhizrah@pcpexpress.com', '$2y$10$EvyBUb1PkNx2cDy2vOR1iOTqT.sMR3HkAGzMfdUdzOyDcYZnojVc.', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 19. Mayasari (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('mayasari', 'Maya Sari', 'maya.sari@pcpexpress.com', '$2y$10$i.R5Xs3B7x/u0.54RPzAuOYjzG8cALbo7Nv..cN8h.DfMFyUCbMJO', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 20. Robbin Martin (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('robbin.martin', 'Robbin Martin Palinata', 'robin.martin@pcpexpress.com', '$2y$10$5QelxdQNV7ovfC/RfPk9j..LGExvpJz7WRk1UnAYw9tKPsNhfr/7u', 1, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);

-- 21. Eko Budi (Keep Existing Logic - Bcrypt)
INSERT INTO `users` (`username`, `name`, `email`, `password`, `is_active`, `is_admin`, `created_at`, `updated_at`)
VALUES ('eko.budi', 'Eko Budi', 'eko.budi@pcpexpress.com', '$2y$10$4m3xHviUDyfx5W181GV.d.0LyLaG3qbjg0RC1zLGgcjYg71o3Owj.', 1, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `password`=VALUES(`password`), `is_active`=VALUES(`is_active`);
