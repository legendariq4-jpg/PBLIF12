-- =====================================================================
--  PlantCare — Pencatatan Tanaman dan Jadwal Perawatan
--  Skema + data contoh. Kompatibel MySQL 5.7+ / MariaDB 10.3+
--  (tanpa CTE, tanpa window function, tanpa tipe JSON).
--
--  Cara pakai: phpMyAdmin -> Import -> pilih file ini -> Go.
--  Semua tanggal contoh dihitung relatif terhadap CURDATE(), jadi data
--  selalu terasa "hari ini" kapan pun file ini di-import.
--
--  Akun demo (password: password123)
--    admin@plantcare.app        -> Administrator
--    sahabat.hijau@example.com  -> Pengguna
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `plantcare`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `plantcare`;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `growth_notes`;
DROP TABLE IF EXISTS `care_tasks`;
DROP TABLE IF EXISTS `care_schedules`;
DROP TABLE IF EXISTS `plants`;
DROP TABLE IF EXISTS `care_rules`;
DROP TABLE IF EXISTS `plant_catalog`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
--  Tabel
-- ---------------------------------------------------------------------

CREATE TABLE `users` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(100) NOT NULL,
  `email`           VARCHAR(150) NOT NULL,
  `password_hash`   VARCHAR(255) NOT NULL,
  `role`            ENUM('user','admin') NOT NULL DEFAULT 'user',
  `status`          ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `city`            VARCHAR(100) NULL,
  `notify_reminder` TINYINT(1) NOT NULL DEFAULT 1,
  `reminder_time`   TIME NOT NULL DEFAULT '07:00:00',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NULL,
  `last_active_at`  DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plant_catalog` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `latin_name`  VARCHAR(150) NOT NULL,
  `category`    VARCHAR(60)  NOT NULL,
  `light`       VARCHAR(60)  NOT NULL,
  `humidity`    VARCHAR(60)  NOT NULL,
  `difficulty`  ENUM('mudah','sedang','sulit') NOT NULL DEFAULT 'mudah',
  `description` TEXT NULL,
  `care_tip`    VARCHAR(255) NULL,
  `image`       VARCHAR(255) NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_catalog_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aturan perawatan bawaan per jenis tanaman. Dipakai sebagai jadwal awal
-- saat pengguna menambahkan tanaman dari katalog.
CREATE TABLE `care_rules` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `catalog_id`    INT UNSIGNED NOT NULL,
  `care_type`     ENUM('siram','pupuk','semprot','pangkas','ganti_pot') NOT NULL,
  `interval_days` SMALLINT UNSIGNED NOT NULL,
  `default_time`  TIME NOT NULL DEFAULT '08:00:00',
  `tip`           VARCHAR(255) NULL,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rule_catalog_type` (`catalog_id`, `care_type`),
  CONSTRAINT `fk_rules_catalog` FOREIGN KEY (`catalog_id`)
    REFERENCES `plant_catalog` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plants` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `catalog_id`    INT UNSIGNED NULL,
  `name`          VARCHAR(100) NOT NULL,
  `latin_name`    VARCHAR(150) NULL,
  `location`      VARCHAR(100) NOT NULL,
  `light`         VARCHAR(60)  NULL,
  `photo`         VARCHAR(255) NULL,
  `health_status` ENUM('sehat','perlu_perhatian','sakit') NOT NULL DEFAULT 'sehat',
  `acquired_at`   DATE NOT NULL,
  `notes`         TEXT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_plants_user` (`user_id`),
  CONSTRAINT `fk_plants_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_plants_catalog` FOREIGN KEY (`catalog_id`)
    REFERENCES `plant_catalog` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jadwal berulang milik satu tanaman, contoh: siram setiap 3 hari pukul 08.00.
-- Satu tanaman hanya punya satu jadwal per jenis perawatan.
CREATE TABLE `care_schedules` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id`      INT UNSIGNED NOT NULL,
  `care_type`     ENUM('siram','pupuk','semprot','pangkas','ganti_pot') NOT NULL,
  `interval_days` SMALLINT UNSIGNED NOT NULL,
  `care_time`     TIME NOT NULL DEFAULT '08:00:00',
  `start_date`    DATE NOT NULL,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schedule_plant_type` (`plant_id`, `care_type`),
  CONSTRAINT `fk_schedules_plant` FOREIGN KEY (`plant_id`)
    REFERENCES `plants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu kemunculan jadwal pada tanggal tertentu. Dibuat otomatis oleh
-- aplikasi (ensure_tasks) untuk rentang beberapa hari ke depan.
CREATE TABLE `care_tasks` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `schedule_id`  INT UNSIGNED NOT NULL,
  `plant_id`     INT UNSIGNED NOT NULL,
  `user_id`      INT UNSIGNED NOT NULL,
  `care_type`    ENUM('siram','pupuk','semprot','pangkas','ganti_pot') NOT NULL,
  `due_date`     DATE NOT NULL,
  `due_time`     TIME NOT NULL,
  `status`       ENUM('pending','done') NOT NULL DEFAULT 'pending',
  `completed_at` DATETIME NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_schedule_date` (`schedule_id`, `due_date`),
  KEY `idx_tasks_user_date` (`user_id`, `due_date`),
  KEY `idx_tasks_date_status` (`due_date`, `status`),
  CONSTRAINT `fk_tasks_schedule` FOREIGN KEY (`schedule_id`)
    REFERENCES `care_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_plant` FOREIGN KEY (`plant_id`)
    REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `growth_notes` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id`      INT UNSIGNED NOT NULL,
  `user_id`       INT UNSIGNED NOT NULL,
  `title`         VARCHAR(120) NOT NULL,
  `note`          TEXT NOT NULL,
  `height_cm`     DECIMAL(6,1) NULL,
  `leaf_count`    SMALLINT UNSIGNED NULL,
  `plant_condition`     ENUM('sehat','perlu_perhatian','sakit') NOT NULL DEFAULT 'sehat',
  `photo`         VARCHAR(255) NULL,
  `noted_at`      DATETIME NOT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notes_plant` (`plant_id`, `noted_at`),
  CONSTRAINT `fk_notes_plant` FOREIGN KEY (`plant_id`)
    REFERENCES `plants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notes_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Riwayat aktivitas yang tampil di "Riwayat terbaru".
CREATE TABLE `activity_logs` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `plant_id`    INT UNSIGNED NULL,
  `task_id`     INT UNSIGNED NULL,
  `type`        ENUM('perawatan','catatan','tanaman','akun') NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user_date` (`user_id`, `created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_logs_plant` FOREIGN KEY (`plant_id`)
    REFERENCES `plants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_logs_task` FOREIGN KEY (`task_id`)
    REFERENCES `care_tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `type`       ENUM('tugas','peringatan','pencapaian','sistem') NOT NULL DEFAULT 'sistem',
  `title`      VARCHAR(150) NOT NULL,
  `message`    VARCHAR(255) NOT NULL,
  `link`       VARCHAR(255) NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Data contoh: pengguna (password semua akun: password123)
-- ---------------------------------------------------------------------

SET @pw = '$2y$10$ASCMFnH0xlBy3zfv5WpRpuPudeLEg.GTwopzJuvTS5aHmVc1vFkjW';

INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`status`,`city`,`created_at`,`last_active_at`) VALUES
 (1,  'Admin PlantCare',   'admin@plantcare.app',              @pw, 'admin', 'aktif',    'Batam',      CURDATE() - INTERVAL 90 DAY, TIMESTAMP(CURDATE(), '09:40:00')),
 (2,  'Sahabat Hijau',     'sahabat.hijau@example.com',        @pw, 'user',  'aktif',    'Batam',      CURDATE() - INTERVAL 40 DAY, TIMESTAMP(CURDATE(), '09:41:00')),
 (3,  'Nadia Putri',       'nadia.putri@example.com',          @pw, 'user',  'aktif',    'Bandung',    CURDATE() - INTERVAL 75 DAY, TIMESTAMP(CURDATE(), '09:30:00')),
 (4,  'Bima Saputra',      'bima.saputra@example.com',         @pw, 'user',  'aktif',    'Yogyakarta', CURDATE() - INTERVAL 70 DAY, TIMESTAMP(CURDATE(), '08:45:00')),
 (5,  'Rani Lestari',      'rani.lestari@example.com',         @pw, 'user',  'nonaktif', 'Semarang',   CURDATE() - INTERVAL 68 DAY, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '16:10:00')),
 (6,  'Dimas Pratama',     'dimas.pratama@example.com',        @pw, 'user',  'aktif',    'Jakarta',    CURDATE() - INTERVAL 62 DAY, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:12:00')),
 (7,  'Ayu Wulandari',     'ayu.wulandari@example.com',        @pw, 'user',  'aktif',    'Surabaya',   CURDATE() - INTERVAL 60 DAY, TIMESTAMP(CURDATE(), '07:55:00')),
 (8,  'Fajar Nugroho',     'fajar.nugroho@example.com',        @pw, 'user',  'aktif',    'Malang',     CURDATE() - INTERVAL 58 DAY, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:20:00')),
 (9,  'Intan Permata',     'intan.permata@example.com',        @pw, 'user',  'aktif',    'Medan',      CURDATE() - INTERVAL 55 DAY, TIMESTAMP(CURDATE(), '06:48:00')),
 (10, 'Rizky Ramadhan',    'rizky.ramadhan@example.com',       @pw, 'user',  'aktif',    'Pekanbaru',  CURDATE() - INTERVAL 50 DAY, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '21:05:00')),
 (11, 'Salsabila Azzahra', 'salsabila.azzahra@example.com',    @pw, 'user',  'aktif',    'Depok',      CURDATE() - INTERVAL 47 DAY, TIMESTAMP(CURDATE(), '08:02:00')),
 (12, 'Yoga Firmansyah',   'yoga.firmansyah@example.com',      @pw, 'user',  'aktif',    'Bogor',      CURDATE() - INTERVAL 44 DAY, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '07:30:00')),
 (13, 'Putri Maharani',    'putri.maharani@example.com',       @pw, 'user',  'aktif',    'Denpasar',   CURDATE() - INTERVAL 41 DAY, TIMESTAMP(CURDATE(), '09:12:00')),
 (14, 'Arif Hidayat',      'arif.hidayat@example.com',         @pw, 'user',  'nonaktif', 'Padang',     CURDATE() - INTERVAL 39 DAY, TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '10:00:00')),
 (15, 'Citra Anggraini',   'citra.anggraini@example.com',      @pw, 'user',  'aktif',    'Makassar',   CURDATE() - INTERVAL 33 DAY, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:44:00')),
 (16, 'Galih Prakoso',     'galih.prakoso@example.com',        @pw, 'user',  'aktif',    'Solo',       CURDATE() - INTERVAL 28 DAY, TIMESTAMP(CURDATE(), '06:30:00')),
 (17, 'Maya Kusuma',       'maya.kusuma@example.com',          @pw, 'user',  'aktif',    'Balikpapan', CURDATE() - INTERVAL 24 DAY, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:15:00')),
 (18, 'Hendra Wijaya',     'hendra.wijaya@example.com',        @pw, 'user',  'aktif',    'Palembang',  CURDATE() - INTERVAL 21 DAY, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '08:05:00')),
 (19, 'Laras Sekar',       'laras.sekar@example.com',          @pw, 'user',  'aktif',    'Tangerang',  CURDATE() - INTERVAL 18 DAY, TIMESTAMP(CURDATE(), '08:58:00')),
 (20, 'Tegar Mahendra',    'tegar.mahendra@example.com',       @pw, 'user',  'aktif',    'Batam',      CURDATE() - INTERVAL 1 DAY,  TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:40:00'));

-- ---------------------------------------------------------------------
--  Katalog tanaman + aturan perawatan bawaan
-- ---------------------------------------------------------------------

INSERT INTO `plant_catalog` (`id`,`name`,`latin_name`,`category`,`light`,`humidity`,`difficulty`,`description`,`care_tip`,`image`,`created_at`) VALUES
 (1,  'Monstera',     'Monstera deliciosa',       'Daun hias',       'Tidak langsung',       'Sedang',  'mudah',
      'Tanaman tropis dengan daun lebar berlubang yang makin dramatis seiring usia. Cocok untuk sudut ruangan yang terang.',
      'Siram saat 2–3 cm tanah bagian atas terasa kering.', 'assets/img/plants/monstera.jpg', CURDATE() - INTERVAL 90 DAY),
 (2,  'Sirih gading', 'Epipremnum aureum',        'Tanaman gantung', 'Tidak langsung',       'Sedang',  'mudah',
      'Merambat atau menjuntai dengan daun hati berwarna hijau kekuningan. Sangat toleran untuk pemula.',
      'Daun layu sedikit tanda minta disiram; segar kembali dalam beberapa jam.', 'assets/img/plants/sirih-gading.jpg', CURDATE() - INTERVAL 90 DAY),
 (3,  'Lidah mertua', 'Dracaena trifasciata',     'Sukulen',         'Teduh hingga terang',  'Rendah',  'mudah',
      'Daun tegak berlurik yang menyimpan air. Tahan dibiarkan kering dan cocok di kamar tidur.',
      'Biarkan media tanam kering sepenuhnya sebelum disiram lagi.', 'assets/img/plants/lidah-mertua.jpg', CURDATE() - INTERVAL 90 DAY),
 (4,  'Calathea',     'Goeppertia orbifolia',     'Daun hias',       'Teduh',                'Tinggi',  'sulit',
      'Daun bulat bercorak perak yang menutup saat malam. Peka terhadap udara kering dan air berkapur.',
      'Gunakan air yang sudah diendapkan semalam dan jaga kelembapan.', 'assets/img/plants/calathea.jpg', CURDATE() - INTERVAL 90 DAY),
 (5,  'Peace lily',   'Spathiphyllum wallisii',   'Bunga',           'Teduh',                'Sedang',  'sedang',
      'Daun hijau mengilap dengan bunga putih yang anggun. Akan terkulai jelas saat kekurangan air.',
      'Lap debu di daun sebulan sekali agar fotosintesis optimal.', 'assets/img/plants/peace-lily.jpg', CURDATE() - INTERVAL 88 DAY),
 (6,  'Aglonema',     'Aglaonema ''Red Lipstick''', 'Daun hias',     'Tidak langsung',       'Sedang',  'mudah',
      'Sri rejeki dengan tepi daun merah muda. Warna paling cerah di cahaya terang tidak langsung.',
      'Hindari genangan di pot; akar mudah busuk.', 'assets/img/plants/aglonema.jpg', CURDATE() - INTERVAL 88 DAY),
 (7,  'Kaktus bola',  'Mammillaria sp.',          'Kaktus & sukulen','Langsung',             'Rendah',  'mudah',
      'Kaktus mungil berduri halus yang menyukai sinar matahari pagi dan media porous.',
      'Siram sedikit saja, lalu tunggu hingga media benar-benar kering.', 'assets/img/plants/kaktus.jpg', CURDATE() - INTERVAL 85 DAY),
 (8,  'Lili paris',   'Chlorophytum comosum',     'Tanaman gantung', 'Terang tidak langsung','Sedang',  'mudah',
      'Daun lurik hijau-putih yang menghasilkan anakan menggantung. Mudah diperbanyak.',
      'Ujung daun cokelat biasanya karena air keran berklorin.', 'assets/img/plants/lili-paris.jpg', CURDATE() - INTERVAL 80 DAY),
 (9,  'Pakis Boston', 'Nephrolepis exaltata',     'Pakis',           'Teduh',                'Tinggi',  'sedang',
      'Pakis rimbun dengan daun menjuntai. Senang tempat lembap seperti balkon teduh atau kamar mandi.',
      'Jangan biarkan media kering total; semprot daun saat udara panas.', 'assets/img/plants/pakis-boston.jpg', CURDATE() - INTERVAL 80 DAY),
 (10, 'Karet kebo',   'Ficus elastica',           'Pohon indoor',    'Terang tidak langsung','Sedang',  'sedang',
      'Daun tebal mengilap di batang tegak. Bisa tumbuh tinggi dan menjadi titik fokus ruangan.',
      'Putar pot seperempat putaran tiap minggu agar tumbuh tegak merata.', 'assets/img/plants/karet-kebo.jpg', CURDATE() - INTERVAL 75 DAY);

INSERT INTO `care_rules` (`catalog_id`,`care_type`,`interval_days`,`default_time`,`tip`) VALUES
 (1,  'siram',   3,  '08:00:00', 'Siram perlahan hingga air keluar dari lubang pot.'),
 (1,  'pupuk',   14, '16:00:00', 'Pupuk cair NPK seimbang dengan setengah dosis.'),
 (1,  'pangkas', 60, '15:00:00', 'Potong daun tua yang menguning di pangkal tangkai.'),
 (2,  'siram',   4,  '09:00:00', 'Siram saat permukaan tanah kering disentuh.'),
 (2,  'pupuk',   30, '16:00:00', 'Pupuk cair ringan sebulan sekali.'),
 (3,  'siram',   10, '07:30:00', 'Pastikan tidak ada air menggenang di roset daun.'),
 (3,  'pupuk',   60, '16:00:00', 'Pupuk kaktus dosis rendah saat musim tumbuh.'),
 (4,  'siram',   3,  '08:30:00', 'Gunakan air endapan semalam atau air hujan.'),
 (4,  'semprot', 2,  '10:00:00', 'Semprot kabut halus ke sekitar daun, bukan membasahi.'),
 (4,  'pupuk',   30, '16:00:00', 'Pupuk cair setengah dosis.'),
 (5,  'siram',   3,  '08:00:00', 'Siram begitu daun mulai terkulai.'),
 (5,  'pupuk',   30, '16:00:00', 'Pupuk berimbang untuk merangsang bunga.'),
 (6,  'siram',   5,  '08:00:00', 'Siram saat separuh media sudah kering.'),
 (6,  'pupuk',   30, '16:00:00', 'Pupuk daun untuk menjaga warna tetap cerah.'),
 (7,  'siram',   14, '07:00:00', 'Siram sedikit di pangkal, jangan kena badan kaktus.'),
 (7,  'pupuk',   60, '16:00:00', 'Pupuk khusus kaktus, sangat encer.'),
 (8,  'siram',   4,  '09:30:00', 'Pakai air yang diendapkan agar ujung daun tidak cokelat.'),
 (8,  'pupuk',   30, '16:00:00', 'Pupuk cair ringan sebulan sekali.'),
 (9,  'siram',   2,  '07:00:00', 'Jaga media tetap lembap, tidak becek.'),
 (9,  'semprot', 2,  '11:00:00', 'Semprot daun saat siang terasa panas.'),
 (10, 'siram',   7,  '08:00:00', 'Siram saat 5 cm media bagian atas kering.'),
 (10, 'pupuk',   30, '16:00:00', 'Pupuk NPK seimbang saat musim hujan.'),
 (10, 'pangkas', 60, '15:00:00', 'Pangkas pucuk agar tumbuh bercabang.');

-- ---------------------------------------------------------------------
--  Tanaman milik Sahabat Hijau (akun demo utama)
-- ---------------------------------------------------------------------

INSERT INTO `plants` (`id`,`user_id`,`catalog_id`,`name`,`latin_name`,`location`,`light`,`health_status`,`acquired_at`,`notes`,`created_at`) VALUES
 (1, 2, 1,  'Monstera',     'Monstera deliciosa',     'Teras depan',  'Tidak langsung',       'sehat',           CURDATE() - INTERVAL 16 DAY, 'Hadiah pindahan rumah. Ditopang tiang moss.', TIMESTAMP(CURDATE() - INTERVAL 16 DAY, '10:12:00')),
 (2, 2, 2,  'Sirih gading', 'Epipremnum aureum',      'Ruang belajar','Tidak langsung',       'sehat',           CURDATE() - INTERVAL 38 DAY, 'Digantung di rak buku dekat jendela.',        TIMESTAMP(CURDATE() - INTERVAL 38 DAY, '15:30:00')),
 (3, 2, 3,  'Lidah mertua', 'Dracaena trifasciata',   'Kamar tidur',  'Teduh hingga terang',  'sehat',           CURDATE() - INTERVAL 35 DAY, NULL,                                          TIMESTAMP(CURDATE() - INTERVAL 35 DAY, '19:05:00')),
 (4, 2, 4,  'Calathea',     'Goeppertia orbifolia',   'Ruang tamu',   'Teduh',                'perlu_perhatian', CURDATE() - INTERVAL 30 DAY, 'Jauhkan dari AC langsung.',                    TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '11:40:00')),
 (5, 2, 6,  'Aglonema',     'Aglaonema ''Red Lipstick''', 'Ruang tamu','Tidak langsung',      'sehat',           CURDATE() - INTERVAL 27 DAY, NULL,                                          TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '09:20:00')),
 (6, 2, 8,  'Lili paris',   'Chlorophytum comosum',   'Dapur',        'Terang tidak langsung','sehat',           CURDATE() - INTERVAL 25 DAY, 'Anakan pertama siap dipindah ke pot baru.',    TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '17:15:00')),
 (7, 2, 9,  'Pakis Boston', 'Nephrolepis exaltata',   'Balkon',       'Teduh',                'sehat',           CURDATE() - INTERVAL 21 DAY, NULL,                                          TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '08:00:00')),
 (8, 2, 10, 'Karet kebo',   'Ficus elastica',         'Ruang kerja',  'Terang tidak langsung','sehat',           CURDATE() - INTERVAL 19 DAY, NULL,                                          TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '13:45:00'));

-- start_date diatur supaya "hari ini" persis ada 3 tugas:
-- Siram Monstera 08.00, Siram Sirih gading 09.00 (selesai 09.05), Pupuk Monstera 16.00.
INSERT INTO `care_schedules` (`id`,`plant_id`,`care_type`,`interval_days`,`care_time`,`start_date`,`created_at`) VALUES
 (1,  1, 'siram',   3,  '08:00:00', CURDATE() - INTERVAL 15 DAY, TIMESTAMP(CURDATE() - INTERVAL 16 DAY, '10:12:00')),
 (2,  1, 'pupuk',   14, '16:00:00', CURDATE() - INTERVAL 14 DAY, TIMESTAMP(CURDATE() - INTERVAL 16 DAY, '10:12:00')),
 (3,  2, 'siram',   4,  '09:00:00', CURDATE() - INTERVAL 36 DAY, TIMESTAMP(CURDATE() - INTERVAL 38 DAY, '15:30:00')),
 (4,  2, 'pupuk',   30, '16:00:00', CURDATE() - INTERVAL 20 DAY, TIMESTAMP(CURDATE() - INTERVAL 38 DAY, '15:30:00')),
 (5,  3, 'siram',   10, '07:30:00', CURDATE() - INTERVAL 33 DAY, TIMESTAMP(CURDATE() - INTERVAL 35 DAY, '19:05:00')),
 (6,  4, 'siram',   3,  '08:30:00', CURDATE() - INTERVAL 28 DAY, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '11:40:00')),
 (7,  4, 'semprot', 2,  '10:00:00', CURDATE() - INTERVAL 3 DAY,  TIMESTAMP(CURDATE() - INTERVAL 3 DAY,  '18:00:00')),
 (8,  5, 'siram',   5,  '08:00:00', CURDATE() - INTERVAL 27 DAY, TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '09:20:00')),
 (9,  6, 'siram',   4,  '09:30:00', CURDATE() - INTERVAL 25 DAY, TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '17:15:00')),
 (10, 7, 'siram',   2,  '07:00:00', CURDATE() - INTERVAL 21 DAY, TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '08:00:00')),
 (11, 8, 'siram',   7,  '08:00:00', CURDATE() - INTERVAL 17 DAY, TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '13:45:00')),
 (12, 8, 'pangkas', 30, '15:00:00', CURDATE() - INTERVAL 19 DAY, TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '13:45:00'));

-- ---------------------------------------------------------------------
--  Tanaman pengguna lain, dibangkitkan dari katalog secara deterministik
--  (2–7 tanaman per pengguna, lokasi & tanggal bervariasi).
-- ---------------------------------------------------------------------

INSERT INTO `plants` (`user_id`,`catalog_id`,`name`,`latin_name`,`location`,`light`,`health_status`,`acquired_at`,`created_at`)
SELECT u.id, c.id, c.name, c.latin_name,
       ELT(1 + MOD(u.id + c.id, 7), 'Teras depan','Ruang tamu','Kamar tidur','Balkon','Dapur','Ruang kerja','Kamar mandi'),
       c.light,
       IF(MOD(u.id * c.id, 9) = 0, 'perlu_perhatian', 'sehat'),
       GREATEST(DATE(u.created_at), CURDATE() - INTERVAL (15 + MOD(u.id * 11 + c.id * 5, 45)) DAY),
       TIMESTAMP(GREATEST(DATE(u.created_at), CURDATE() - INTERVAL (15 + MOD(u.id * 11 + c.id * 5, 45)) DAY), '09:00:00')
FROM users u
JOIN plant_catalog c
WHERE u.id > 2
  AND MOD(u.id * 7 + c.id * 3, 10) < 2 + MOD(u.id, 6)
ORDER BY u.id, c.id;

INSERT INTO `care_schedules` (`plant_id`,`care_type`,`interval_days`,`care_time`,`start_date`,`created_at`)
SELECT p.id, r.care_type, r.interval_days, r.default_time,
       p.acquired_at + INTERVAL MOD(p.id, r.interval_days) DAY,
       p.created_at
FROM plants p
JOIN care_rules r ON r.catalog_id = p.catalog_id AND r.care_type IN ('siram','pupuk','semprot')
WHERE p.user_id > 2
ORDER BY p.id, r.id;

-- ---------------------------------------------------------------------
--  Riwayat tugas 14 hari terakhir (pengguna aktif). ±86% selesai,
--  akun demo Sahabat Hijau selalu menyelesaikan tugasnya.
-- ---------------------------------------------------------------------

INSERT INTO `care_tasks` (`schedule_id`,`plant_id`,`user_id`,`care_type`,`due_date`,`due_time`,`status`,`completed_at`,`created_at`)
SELECT s.id, s.plant_id, p.user_id, s.care_type, d.dt, s.care_time,
       IF(p.user_id = 2 OR MOD(s.id * 13 + d.n * 7, 100) < 86, 'done', 'pending'),
       IF(p.user_id = 2 OR MOD(s.id * 13 + d.n * 7, 100) < 86,
          TIMESTAMP(d.dt, s.care_time) + INTERVAL MOD(s.id * 7 + d.n * 3, 40) MINUTE, NULL),
       TIMESTAMP(d.dt, '00:00:00')
FROM care_schedules s
JOIN plants p ON p.id = s.plant_id
JOIN users u  ON u.id = p.user_id AND u.status = 'aktif'
JOIN (
  SELECT n, CURDATE() - INTERVAL n DAY AS dt FROM (
    SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
    UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
    UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
  ) seq
) d ON d.dt >= s.start_date AND MOD(DATEDIFF(d.dt, s.start_date), s.interval_days) = 0
ORDER BY d.dt, s.care_time, s.id;

-- Tugas hari ini milik pengguna lain yang jamnya sudah lewat saat import:
-- sebagian besar sudah diselesaikan (sisanya dibuat aplikasi sebagai "belum").
INSERT INTO `care_tasks` (`schedule_id`,`plant_id`,`user_id`,`care_type`,`due_date`,`due_time`,`status`,`completed_at`,`created_at`)
SELECT s.id, s.plant_id, p.user_id, s.care_type, CURDATE(), s.care_time, 'done',
       LEAST(NOW(), TIMESTAMP(CURDATE(), s.care_time) + INTERVAL MOD(s.id * 7, 40) MINUTE),
       TIMESTAMP(CURDATE(), '00:00:00')
FROM care_schedules s
JOIN plants p ON p.id = s.plant_id
JOIN users u  ON u.id = p.user_id AND u.status = 'aktif'
WHERE p.user_id > 2
  AND s.care_time <= CURTIME()
  AND CURDATE() >= s.start_date
  AND MOD(DATEDIFF(CURDATE(), s.start_date), s.interval_days) = 0
  AND MOD(s.id * 13, 100) < 86;

-- Detail yang tampil di desain: Monstera disiram 3 hari lalu pukul 08.10.
UPDATE `care_tasks` SET `completed_at` = TIMESTAMP(`due_date`, '08:10:00')
WHERE `schedule_id` = 1 AND `due_date` = CURDATE() - INTERVAL 3 DAY;

-- Tugas hari ini yang sudah diselesaikan: Siram Sirih gading pukul 09.05.
INSERT INTO `care_tasks` (`schedule_id`,`plant_id`,`user_id`,`care_type`,`due_date`,`due_time`,`status`,`completed_at`,`created_at`) VALUES
 (3, 2, 2, 'siram', CURDATE(), '09:00:00', 'done', TIMESTAMP(CURDATE(), '09:05:00'), TIMESTAMP(CURDATE(), '00:00:00'));

-- ---------------------------------------------------------------------
--  Catatan pertumbuhan (Sahabat Hijau + beberapa pengguna lain)
-- ---------------------------------------------------------------------

INSERT INTO `growth_notes` (`plant_id`,`user_id`,`title`,`note`,`height_cm`,`leaf_count`,`plant_condition`,`noted_at`) VALUES
 (1, 2, 'Muncul satu daun baru',
     'Muncul satu daun baru. Daun tampak segar, media tanam masih sedikit lembap.',
     82.0, 14, 'sehat', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '15:20:00')),
 (1, 2, 'Akar udara mulai tumbuh',
     'Dua akar udara baru keluar dari batang utama dan mulai menempel ke tiang moss.',
     80.5, 13, 'sehat', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '16:05:00')),
 (2, 2, 'Sulur terpanjang 60 cm',
     'Sulur terpanjang sudah mencapai 60 cm. Dua stek dipindah ke botol air untuk diperbanyak.',
     60.0, 41, 'sehat', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:10:00')),
 (4, 2, 'Ujung daun mengering',
     'Ujung dua daun mengering kecokelatan. Kelembapan ruang tamu rendah karena AC, mulai semprot daun dua hari sekali.',
     34.0, 11, 'perlu_perhatian', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '18:00:00')),
 (3, 2, 'Tunas anakan muncul',
     'Satu tunas anakan muncul di sisi pot. Daun induk tetap tegak dan kokoh.',
     48.0, 9,  'sehat', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '20:30:00')),
 (7, 2, 'Tunas baru di tengah',
     'Beberapa daun tua rontok ke lantai balkon, tetapi tunas baru tumbuh rapat di bagian tengah.',
     NULL, NULL, 'sehat', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:45:00')),
 (8, 2, 'Daun ketujuh membuka',
     'Selubung merah di pucuk terlepas dan daun ketujuh membuka sempurna. Warna hijau tua mengilap.',
     95.0, 7,  'sehat', TIMESTAMP(CURDATE() - INTERVAL 11 DAY, '12:30:00'));

INSERT INTO `growth_notes` (`plant_id`,`user_id`,`title`,`note`,`plant_condition`,`noted_at`)
SELECT p.id, p.user_id, 'Kondisi mingguan',
       IF(p.health_status = 'sehat',
          'Daun segar dan tegak. Tidak ada tanda hama di balik daun.',
          'Beberapa daun bawah menguning. Frekuensi siram dikurangi sambil diamati.'),
       p.health_status,
       TIMESTAMP(CURDATE() - INTERVAL (MOD(p.id, 6) + 1) DAY, '19:00:00')
FROM plants p
WHERE p.user_id > 2 AND MOD(p.id, 3) = 0;

-- ---------------------------------------------------------------------
--  Riwayat aktivitas, diturunkan dari data di atas
-- ---------------------------------------------------------------------

INSERT INTO `activity_logs` (`user_id`,`plant_id`,`task_id`,`type`,`description`,`created_at`)
SELECT p.user_id, p.id, NULL, 'tanaman', CONCAT('Menambahkan ', p.name, ' ke koleksi'), p.created_at
FROM plants p;

INSERT INTO `activity_logs` (`user_id`,`plant_id`,`task_id`,`type`,`description`,`created_at`)
SELECT t.user_id, t.plant_id, t.id, 'perawatan',
       CONCAT(ELT(FIELD(t.care_type,'siram','pupuk','semprot','pangkas','ganti_pot'),
                  'Penyiraman','Pemupukan','Penyemprotan daun','Pemangkasan','Ganti pot'), ' selesai'),
       t.completed_at
FROM care_tasks t
WHERE t.status = 'done';

INSERT INTO `activity_logs` (`user_id`,`plant_id`,`task_id`,`type`,`description`,`created_at`)
SELECT n.user_id, n.plant_id, NULL, 'catatan',
       CONCAT('Catatan: ', LOWER(LEFT(n.title, 1)), SUBSTRING(n.title, 2)),
       n.noted_at
FROM growth_notes n;

-- ---------------------------------------------------------------------
--  Notifikasi
-- ---------------------------------------------------------------------

INSERT INTO `notifications` (`user_id`,`type`,`title`,`message`,`link`,`is_read`,`created_at`) VALUES
 (2, 'peringatan', 'Calathea butuh perhatian',
     'Ujung daun mengering. Cek kelembapan ruang tamu dan semprot daun hari ini.',
     'user/tanaman-detail.php?id=4', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:00:00')),
 (2, 'pencapaian', 'Rutinitas 14 hari terjaga',
     'Semua perawatan dua pekan terakhir selesai. Tanamanmu berterima kasih!',
     'user/riwayat.php', 1, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00')),
 (2, 'sistem', 'Selamat datang di PlantCare',
     'Mulai dengan menambahkan tanaman pertamamu. Jadwal perawatan dibuat otomatis.',
     'user/tanaman.php', 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '10:00:00')),
 (1, 'sistem', 'Pengguna baru mendaftar',
     'Tegar Mahendra bergabung sebagai pengguna.',
     'admin/pengguna.php?q=tegar', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:40:00')),
 (1, 'peringatan', 'Akun tidak aktif 7 hari',
     'Rani Lestari belum masuk sejak pekan lalu dan berstatus nonaktif.',
     'admin/pengguna.php?status=nonaktif', 1, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '08:00:00'));
