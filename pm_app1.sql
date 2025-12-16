-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.4.28-MariaDB - mariadb.org binary distribution
-- Server OS:                    Win64
-- HeidiSQL Version:             12.5.0.6677
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for pm_app1
CREATE DATABASE IF NOT EXISTS `pm_app1` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `pm_app1`;

-- Dumping structure for table pm_app1.projects
CREATE TABLE IF NOT EXISTS `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `owner_id` (`owner_id`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pm_app1.projects: ~1 rows (approximately)
INSERT INTO `projects` (`id`, `name`, `description`, `owner_id`, `start_date`, `end_date`, `created_at`) VALUES
	(1, 'Website E-Commerce', 'jdushiduwdhiwdw', 3, '2025-12-04', '2026-01-31', '2025-12-03 23:32:46'),
	(2, 'Website UMKM', 'djdkjd', 5, '2025-12-16', '2025-12-31', '2025-12-16 15:40:47'),
	(3, 'Website Pengelolaan Keuangan', 'ghjgjh', 5, '2025-12-16', '2026-02-16', '2025-12-16 16:27:23');

-- Dumping structure for table pm_app1.project_members
CREATE TABLE IF NOT EXISTS `project_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` enum('anggota','stakeholder') NOT NULL DEFAULT 'anggota',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_project_user` (`project_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pm_app1.project_members: ~0 rows (approximately)
INSERT INTO `project_members` (`id`, `project_id`, `user_id`, `role`, `created_at`) VALUES
	(1, 3, 1, 'anggota', '2025-12-16 16:27:23'),
	(2, 3, 4, 'anggota', '2025-12-16 16:27:23');

-- Dumping structure for table pm_app1.sprints
CREATE TABLE IF NOT EXISTS `sprints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `pic_id` int(11) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `goal` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `fk_sprints_pic` (`pic_id`),
  CONSTRAINT `fk_sprints_pic` FOREIGN KEY (`pic_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sprints_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pm_app1.sprints: ~2 rows (approximately)
INSERT INTO `sprints` (`id`, `project_id`, `pic_id`, `name`, `start_date`, `end_date`, `goal`, `created_at`) VALUES
	(2, 2, 4, 'Analisis Kebutuhan', '2025-12-16', '2025-12-23', 'hkhjhk', '2025-12-16 15:47:10'),
	(3, 2, 1, 'Design System', '2025-12-19', '2025-12-26', 'hkjkj', '2025-12-16 15:53:00'),
	(5, 3, 4, 'Analisis Kebutuhan', '2025-12-16', '2025-12-23', 'nn', '2025-12-16 16:28:02');

-- Dumping structure for table pm_app1.sprint_members
CREATE TABLE IF NOT EXISTS `sprint_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sprint_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `sprint_user` (`sprint_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `sprint_members_ibfk_1` FOREIGN KEY (`sprint_id`) REFERENCES `sprints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sprint_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pm_app1.sprint_members: ~4 rows (approximately)
INSERT INTO `sprint_members` (`id`, `sprint_id`, `user_id`, `joined_at`) VALUES
	(3, 2, 4, '2025-12-16 15:51:18'),
	(4, 2, 5, '2025-12-16 15:51:18'),
	(5, 3, 1, '2025-12-16 15:53:00'),
	(6, 3, 5, '2025-12-16 15:53:00'),
	(13, 5, 4, '2025-12-16 16:28:02'),
	(14, 5, 1, '2025-12-16 16:28:02'),
	(15, 5, 5, '2025-12-16 16:28:02');

-- Dumping structure for table pm_app1.tasks
CREATE TABLE IF NOT EXISTS `tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sprint_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `status` enum('backlog','in_progress','review','done') NOT NULL DEFAULT 'backlog',
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `due_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sprint_id` (`sprint_id`),
  KEY `assigned_to` (`assigned_to`),
  CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`sprint_id`) REFERENCES `sprints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pm_app1.tasks: ~2 rows (approximately)
INSERT INTO `tasks` (`id`, `sprint_id`, `title`, `description`, `assigned_to`, `status`, `priority`, `created_at`, `due_date`) VALUES
	(1, 5, 'Wawancara', 'jghjj', 1, 'backlog', 'medium', '2025-12-16 17:38:16', '2025-12-19'),
	(2, 5, 'wawancara', 'hjkk', 1, 'backlog', 'medium', '2025-12-16 17:39:11', '2025-12-19');

-- Dumping structure for table pm_app1.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('manager','anggota','stakeholder') NOT NULL DEFAULT 'anggota',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pm_app1.users: ~4 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
	(1, 'Najwa Sabila Dira', 'najwa@gmail.com', '$2y$10$91czNpBJCLMnfk4WKXDEzO88dWC0fU3ITEyZba6Qry63.l9Kv7yQi', 'anggota', '2025-12-03 23:10:37'),
	(3, 'Najwa Sabila Dira Rahma', 'najwa123@gmail.com', '$2y$10$mSi1IfF1T.VQOBpREqIi.u.ppScEtzWjlpGSwL1V1nO/T7OZa3Lj.', 'manager', '2025-12-03 23:23:05'),
	(4, 'jesika ourelia', 'jes@gmail.com', '$2y$10$azV4hFHLCxa8myTlqHw8hutoxAR5eqRQW4X1OEH.HbTtuml/FaZki', 'anggota', '2025-12-03 23:36:18'),
	(5, 'Aldi Winandar', 'aldi@gmail.com', '$2y$10$kq9gb4nC7oyzHAXR9ddtb.hDMErsyK.36xXKj93akno4xQ9fz67t.', 'manager', '2025-12-16 15:40:08');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
