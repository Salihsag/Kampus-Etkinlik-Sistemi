-- Kampüs Etkinlik & Kulüp Yönetim Sistemi — veritabanı şeması + DEMO verisi
-- Kullanım: phpMyAdmin > İçe Aktar  (veya)  mysql -u root -p < kampus_etkinlik_db.sql
-- Demo hesaplar:  admin@kmu.edu.tr / admin123 · ogrenci@kmu.edu.tr / demo123 · baskan@kmu.edu.tr / demo123 (Siber Güvenlik kulüp başkanı)
-- Gerçek kullanımda bu şifreleri mutlaka değiştirin.

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `kampus_etkinlik_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `kampus_etkinlik_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `reviews`, `club_managers`, `registrations`, `events`, `clubs`, `users`, `messages`, `announcements`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clubs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `description` text,
  `logo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `events` (
  `id` int NOT NULL AUTO_INCREMENT,
  `club_id` int NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text,
  `event_date` datetime NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `category` varchar(40) DEFAULT NULL,
  `quota` int NOT NULL,
  `poster_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `club_id` (`club_id`),
  KEY `event_date` (`event_date`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `registrations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_id` int NOT NULL,
  `user_id` int NOT NULL,
  `status` enum('approved','waiting','cancelled') NOT NULL DEFAULT 'approved',   -- waiting = bekleme listesi
  `attended` tinyint(1) NOT NULL DEFAULT 0,                                     -- yoklama
  `qr_token` varchar(32) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_event_user` (`event_id`,`user_id`),
  UNIQUE KEY `uniq_qr_token` (`qr_token`),   -- aynı kişi aynı etkinliğe iki kez başvuramaz
  KEY `user_id` (`user_id`),
  CONSTRAINT `registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `registrations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `announcements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `club_managers` (
  `club_id` int NOT NULL,
  `user_id` int NOT NULL,
  PRIMARY KEY (`club_id`,`user_id`),
  CONSTRAINT `cm_club` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_id` int NOT NULL,
  `user_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_review` (`event_id`,`user_id`),
  CONSTRAINT `rv_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== DEMO VERİSİ (tarihler içe aktarma anına göre otomatik hesaplanır) =====
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`) VALUES
 (1,'Yönetici','admin@kmu.edu.tr','$2y$10$wzE6TEFdXbB6XMN35dVYFumw4yXrgNtcxbwKzNPGp5gzVgR23o8mC','admin'),
 (2,'Demo Öğrenci','ogrenci@kmu.edu.tr','$2y$10$0028xO/u8llCBXVRe75WBeEOgfBZylSl0IvFpTtj6Oa.E09mSxugW','user'),
 (3,'Ayşe Yılmaz','ayse@kmu.edu.tr','$2y$10$0028xO/u8llCBXVRe75WBeEOgfBZylSl0IvFpTtj6Oa.E09mSxugW','user'),
 (4,'Mehmet Kaya','mehmet@kmu.edu.tr','$2y$10$0028xO/u8llCBXVRe75WBeEOgfBZylSl0IvFpTtj6Oa.E09mSxugW','user'),
 (5,'Kulüp Başkanı','baskan@kmu.edu.tr','$2y$10$0028xO/u8llCBXVRe75WBeEOgfBZylSl0IvFpTtj6Oa.E09mSxugW','user');

INSERT INTO `clubs` (`id`,`name`,`description`,`logo_path`) VALUES
 (1,'Siber Güvenlik','Siber güvenlik, ağ ve yazılım güvenliği üzerine eğitimler ve CTF çalışmaları yapan kulüp.','assets/img/clubs/siber.png'),
 (2,'Spor Kulübü','Wushu, cimnastik, tekvando ve judo gibi branşlarda antrenman ve turnuvalar düzenler.','assets/img/clubs/spor.png'),
 (3,'Oyun ve E-Spor','FPS ve strateji oyunlarında turnuvalar, rekabetçi bir topluluk ve takım çalışması.','assets/img/clubs/espor.png'),
 (4,'Fotoğrafçılık','Fotoğraf gezileri, atölyeler ve sergilerle görsel kültürü geliştirmeye odaklanır.','assets/img/clubs/foto.png');

INSERT INTO `events` (`id`,`club_id`,`title`,`description`,`event_date`,`location`,`category`,`quota`) VALUES
 (1,1,'Siber Güvenliğe Giriş Eğitimi','Üç oturumluk, temel kavramlardan uygulamalı örneklere uzanan başlangıç seviyesi eğitim.',DATE_ADD(NOW(), INTERVAL 5 DAY),'Amfi 102','Eğitim',10),
 (2,3,'5v5 Counter-Strike Turnuvası','Takım halinde katılınan turnuva; kazanan takıma ödül verilecektir.',DATE_ADD(NOW(), INTERVAL 12 DAY),'Bilgisayar Lab. 105','Turnuva',3),
 (3,2,'Açık Hava Spor Şenliği','Tüm öğrencilere açık, branş tanıtımlı ve deneme antrenmanlı şenlik.',DATE_ADD(NOW(), INTERVAL 20 DAY),'Spor Salonu','Spor',60),
 (4,4,'Kampüs Fotoğraf Yürüyüşü','Kampüsün en güzel köşelerinde birlikte fotoğraf çekiyoruz. Kendi kameranızı/telefonunuzu getirin.',DATE_ADD(NOW(), INTERVAL 9 DAY),'Ana Giriş','Atölye',25),
 (5,1,'CTF Yarışması (Geçen Dönem)','Takımlı bayrak yakalama yarışması.',DATE_SUB(NOW(), INTERVAL 30 DAY),'Bilgisayar Lab. 101','Turnuva',20),
 (6,4,'Portre Fotoğrafı Atölyesi (Geçen Dönem)','Işık ve poz üzerine uygulamalı atölye.',DATE_SUB(NOW(), INTERVAL 60 DAY),'Sanat Atölyesi','Atölye',15);

INSERT INTO `registrations` (`event_id`,`user_id`,`status`,`attended`,`qr_token`) VALUES
 (1,2,'approved',0,SUBSTRING(MD5(RAND()),1,24)),(1,3,'approved',0,SUBSTRING(MD5(RAND()),1,24)),
 (2,2,'approved',0,SUBSTRING(MD5(RAND()),1,24)),(2,3,'approved',0,SUBSTRING(MD5(RAND()),1,24)),(2,4,'approved',0,SUBSTRING(MD5(RAND()),1,24)),
 (4,3,'approved',0,SUBSTRING(MD5(RAND()),1,24)),
 (5,2,'approved',1,SUBSTRING(MD5(RAND()),1,24)),(5,4,'approved',1,SUBSTRING(MD5(RAND()),1,24)),
 (6,2,'approved',1,SUBSTRING(MD5(RAND()),1,24)),(6,3,'approved',1,SUBSTRING(MD5(RAND()),1,24));
-- 2 numaralı etkinlikte kontenjan dolu: bir kişi bekleme listesinde
INSERT INTO `registrations` (`event_id`,`user_id`,`status`,`qr_token`) VALUES (2,5,'waiting',SUBSTRING(MD5(RAND()),1,24));

INSERT INTO `club_managers` (`club_id`,`user_id`) VALUES (1,5);

INSERT INTO `reviews` (`event_id`,`user_id`,`rating`,`comment`) VALUES
 (5,2,5,'Çok eğlenceliydi, soruları güzel hazırlanmıştı.'),
 (5,4,4,'Güzel bir organizasyondu, süre biraz daha uzun olabilirdi.'),
 (6,3,5,'Işık konusunda çok şey öğrendim.');

INSERT INTO `announcements` (`title`,`body`) VALUES
 ('Hoş geldiniz!','Etkinliklere başvurmak için giriş yapmanız yeterli. Kontenjanlar sınırlıdır, erken başvurun.');
