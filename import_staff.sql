SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET COLLATION_CONNECTION = 'utf8mb4_unicode_ci';

-- ============================================
-- DROP TABLES (jika sudah ada)
-- ============================================
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `role_limits`;
DROP TABLE IF EXISTS `allowed_ips`;

-- ============================================
-- TABEL users
-- ============================================
CREATE TABLE `users` (
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
`username` VARCHAR(100) NOT NULL UNIQUE,
`password` VARCHAR(255) NOT NULL,
`nama_staff` VARCHAR(255) NOT NULL,
`role` ENUM('CS', 'CS LINE', 'KKS', 'KS', 'KHMER', 'admin') NOT NULL DEFAULT 'CS',
`remember_token` VARCHAR(64) DEFAULT NULL,
`remember_expiry` DATETIME DEFAULT NULL,
`login_attempts` INT DEFAULT 0,
`last_attempt` DATETIME DEFAULT NULL,
`locked_until` DATETIME DEFAULT NULL,
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
PRIMARY KEY (`id`),
KEY `role` (`role`),
KEY `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL permissions
-- ============================================
CREATE TABLE `permissions` (
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
`staff_name` VARCHAR(255) NOT NULL,
`role` VARCHAR(50) NOT NULL,
`start_time` DATETIME NOT NULL,
`end_time` DATETIME DEFAULT NULL,
`status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
`durasi` VARCHAR(20) DEFAULT NULL,
`keterangan` VARCHAR(100) DEFAULT NULL,
PRIMARY KEY (`id`),
KEY `staff_name` (`staff_name`),
KEY `status` (`status`),
KEY `idx_live_monitoring` (`status`, `end_time`),
KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL role_limits (batas izin keluar per role)
-- ============================================
CREATE TABLE `role_limits` (
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
`role` VARCHAR(50) NOT NULL UNIQUE,
`max_out` INT NOT NULL DEFAULT 0,
PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL allowed_ips (daftar IP yang diizinkan)
-- ============================================
CREATE TABLE `allowed_ips` (
`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
`ip_address` VARCHAR(45) NOT NULL UNIQUE,
`description` VARCHAR(255) DEFAULT NULL,
`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT DATA AWAL USERS
-- ============================================

-- Admin
INSERT INTO `users` (`username`, `password`, `nama_staff`, `role`) VALUES
('admin', '1', 'ADMINISTRATOR SYSTEM', 'admin');

-- Insert CS (19 Users)
INSERT INTO `users` (`username`, `password`, `nama_staff`, `role`) VALUES
('wecaakswidjaya', '1', 'WIDJAYA ( C6202945 / E7721607 )', 'CS'),
('wecaaksdavid879', '1', 'DAVID (C6169860 / E6864058)', 'CS'),
('wecaaeriharian', '1', 'ERI HARIANTO ( C8493406 )', 'CS'),
('wecaamahendran', '1', 'MAHENDRAN ( C6813799 )', 'CS'),
('wecaatommyhasim', '1', 'TOMMY HASIM ( C6735321 )', 'CS'),
('wecaaranjit', '1', 'RANJIT ( X1068990 )', 'CS'),
('wecaawilly713', '1', 'WILLY PERAYUDA ( E0089312 )', 'CS'),
('wecaaalfino', '1', 'ALFINO MUKTI ( C8493352 )', 'CS'),
('wecaaakasfarma', '1', 'AKAS FARMA (C8490102)', 'CS'),
('wecaaromandus', '1', 'ARI ROMANDUS FERNAND (C8386112)', 'CS'),
('wecaasuhanraz', '1', 'SUHAN RAZ (C5862955)', 'CS'),
('wecaarahmadi', '1', 'RAHMADI SORMIN (E0685561)', 'CS'),
('wecaanovalmutta', '1', 'NOVAL MUTTAWALI HAKIM ( E1475015 )', 'CS'),
('wecaaputra91', '1', 'PUTRA ANUGRAH RIZKI ( E1473204 )', 'CS'),
('wecaawiliam', '1', 'WILIAM (E0227447)', 'CS'),
('wecaaputraram', '1', 'PUTRA RAMADHANI ( E1988807 )', 'CS'),
('wecaasiddik25', '1', 'M FAJAR SIDDIK ( C8993287 )', 'CS'),
('wecaajunita535', '1', 'JUNITA MARSHA ( E2817535 )', 'CS'),
('wecaaharianto', '1', 'HARIANTO ( X2242791 )', 'CS');

-- Insert CS LINE (3 Users)
INSERT INTO `users` (`username`, `password`, `nama_staff`, `role`) VALUES
('wecaaandi', '1', 'ANDI ( E4487475 )', 'CS LINE'),
('wecaarinal', '1', 'RINAL ABDILLAH NASUTION ( C8409170 )', 'CS LINE'),
('wecaacharlie19', '1', 'CHARLIE ( C7377694 / E9519110 )', 'CS LINE');

-- Insert KKS (6 Users)
INSERT INTO `users` (`username`, `password`, `nama_staff`, `role`) VALUES
('wecaadaniel91', '1', 'DANIEL ( E0859998 )', 'KKS'),
('wecaamahatsanj', '1', 'MAHAT SANJAYA HARAHAP ( E4340773 )', 'KKS'),
('wecaaamrul928', '1', 'AMRUL ( E2365928 )', 'KKS'),
('wecaadimasadhi', '1', 'DIMAS ADHITYA E6937626', 'KKS'),
('wecaaridzkyram', '1', 'RIDZKY RAMADHAN (E6626714)', 'KKS'),
('wecaaprimanugr', '1', 'PRIMA NUGRAHA (E5112965)', 'KKS');

-- Insert KS (30 Users)
INSERT INTO `users` (`username`, `password`, `nama_staff`, `role`) VALUES
('wecaajonroman', '1', 'JONROMAN PURBA ( C8491005 )', 'KS'),
('wecaagaliprata', '1', 'GALI PRATAMA ( E3773557 )', 'KS'),
('wecaaroydilen', '1', 'ROY DILEN ( C5875009 )', 'KS'),
('wecaaagungdedi', '1', 'AGUNG DEDI IRAWAN (E7089147)', 'KS'),
('wecaamaiceltam', '1', 'MAICEL TAMPUBOLON ( E5843197 )', 'KS'),
('wecaamrezisya', '1', 'M REZI SYAPUTRA ( E6690607 )', 'KS'),
('wecaakhoiruddin', '1', 'KHOIRUDDIN (C9148103 )', 'KS'),
('wecaabambang', '1', 'BAMBANG AGUNG SUTRISNO ( E7520815 )', 'KS'),
('wecaaputra', '1', 'PUTRA INSANY ( E7282317 )', 'KS'),
('wecaaferasalma', '1', 'FERA SALMA (E7632631)', 'KS'),
('wecaarivlanriz', '1', 'RIVLAN RIZKY (E6759553)', 'KS'),
('wecaaahmadandi', '1', 'AHMAD ANDIKA (E7631720)', 'KS'),
('wecaaanggara', '1', 'ANGGARA K S (E7647305)', 'KS'),
('wecaaegaprayud', '1', 'EGA PRAYUDA E2703456', 'KS'),
('wecaaarjun', '1', 'ARJUN PRAISYA E7879939', 'KS'),
('wecaaadityapan', '1', 'ADITYA PANCA X3189356', 'KS'),
('wecaaaudisoy', '1', 'AUDIS OYONG DUANSYAH E7281571', 'KS'),
('wecaaadeojish', '1', 'ADE OJI SHAPUTRA E8491965', 'KS'),
('wecaaandyputra', '1', 'ANDY PUTRA X3618101', 'KS'),
('wecaaalfiansyah', '1', 'ALFIANSYAH E9268104', 'KS'),
('wecaamelanputr', '1', 'MELAN PUTRI TRINITA E0441477', 'KS'),
('wecaagunawan', '1', 'GUNAWAN ( E8261752 )', 'KS'),
('wecaamaya', '1', 'MAYA MARSELA (E7892591)', 'KS'),
('wecaahengki', '1', 'HENGKI SANJAYA ( C7392958 )', 'KS'),
('wecaanazla', '1', 'NAZLA YUSUF NASUTION ( X7654130 )', 'KS'),
('wecaasakila', '1', 'SAKILA ANANDA SARI ( E1231228 )', 'KS'),
('wecaaadamhanaf', '1', 'ADAM HANAFI E5803621', 'KS'),
('wecaaadityapar', '1', 'ADITYA PARMA X7285932', 'KS'),
('wecaarubennata', '1', 'RUBEN NATANAEL SITOMPUL X7111732', 'KS'),
('wecaadimasaddr', '1', 'DIMAS ADDRIYAN E8727741', 'KS');

-- Insert KHMER (3 Users)
INSERT INTO `users` (`username`, `password`, `nama_staff`, `role`) VALUES
('viseysmb888@gmail.com', '1', 'VISEY', 'KHMER'),
('renchhengly88@gmail.com', '1', 'REN CHHENGLY', 'KHMER'),
('retchanthorn79@gmail.com', '1', 'RET CHANTHORN', 'KHMER');

-- ============================================
-- INSERT DEFAULT ROLE LIMITS
-- ============================================
INSERT INTO `role_limits` (`role`, `max_out`) VALUES
('CS', 3),
('CS LINE', 1),
('KKS', 1),
('KS', 3),
('KHMER', 1),
('admin', 0)
ON DUPLICATE KEY UPDATE `max_out` = VALUES(`max_out`);

-- ============================================
-- TAMBAHKAN IP ANDA SENDIRI (opsional)
-- Contoh: INSERT INTO allowed_ips (ip_address, description) VALUES ('103.197.240.20', 'IP KANTOR');
-- ============================================
-- INSERT INTO `allowed_ips` (`ip_address`, `description`) VALUES ('::1', 'Localhost');
-- INSERT INTO `allowed_ips` (`ip_address`, `description`) VALUES ('127.0.0.1', 'Localhost');