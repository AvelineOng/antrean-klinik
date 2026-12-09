-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: antrean_klinik
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `acupuncture_medical_records`
--

DROP TABLE IF EXISTS `acupuncture_medical_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `acupuncture_medical_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `doctor_user_id` bigint unsigned NOT NULL,
  `visit_date` date NOT NULL,
  `chief_complaint` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tcm_diagnosis` text COLLATE utf8mb4_unicode_ci,
  `acupuncture_points` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `actions_performed` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `modalities` text COLLATE utf8mb4_unicode_ci,
  `session_duration_minutes` int DEFAULT '60',
  `patient_response` text COLLATE utf8mb4_unicode_ci,
  `follow_up_plan` text COLLATE utf8mb4_unicode_ci,
  `needs_physiotherapy` tinyint DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_acup_patient_date` (`patient_id`,`visit_date`),
  KEY `appointment_id` (`appointment_id`),
  KEY `doctor_user_id` (`doctor_user_id`),
  CONSTRAINT `acupuncture_medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `acupuncture_medical_records_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `acupuncture_medical_records_ibfk_3` FOREIGN KEY (`doctor_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `acupuncture_medical_records`
--

LOCK TABLES `acupuncture_medical_records` WRITE;
/*!40000 ALTER TABLE `acupuncture_medical_records` DISABLE KEYS */;
INSERT INTO `acupuncture_medical_records` VALUES (7,3,3,2,'2026-11-15','Nyeri pinggang','Sindrom sagnatasi','b12','tes','Jarum Filiform Steril, Electro-Acupuncture, Moksibusi (Moxa), Lampu TDP / Infrared, Bekam / Cupping, Akupunktur Telinga (Auricular)',60,'lebih enakan','ditusuk dibagian kaki',1,'2026-11-15 10:26:57','2026-11-15 10:26:57');
/*!40000 ALTER TABLE `acupuncture_medical_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `therapist_id` bigint unsigned NOT NULL,
  `room_id` bigint unsigned DEFAULT NULL,
  `appointment_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `booking_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registration_source` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'website',
  `appointment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'booked',
  `complaint` text COLLATE utf8mb4_unicode_ci,
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `reminder_sent_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_code` (`booking_code`),
  KEY `idx_appointments_date_time` (`appointment_date`,`start_time`),
  KEY `idx_appointments_code` (`booking_code`),
  KEY `idx_appointments_status` (`appointment_status`),
  KEY `patient_id` (`patient_id`),
  KEY `therapist_id` (`therapist_id`),
  KEY `room_id` (`room_id`),
  KEY `idx_appointments_reminder` (`appointment_date`,`start_time`,`reminder_sent_at`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`),
  CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`room_id`) REFERENCES `treatment_rooms` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,1,1,1,'2026-11-13','09:00:00','10:00:00','KJ-001','website','confirmed','Nyeri pinggang bawah kronis',NULL,NULL,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(2,2,1,2,'2026-11-13','10:00:00','11:00:00','KJ-002','whatsapp','in_progress','Migrain berulang dan insomnia',NULL,NULL,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(3,3,1,3,'2026-11-13','14:00:00','15:00:00','KJ-003','walk_in','completed','Rehabilitasi paska stroke tangan kanan',NULL,NULL,'2026-11-13 12:42:59','2026-11-15 10:26:57'),(25,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-20261116-001','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(26,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-20261116-002','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(27,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-20261116-003','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(28,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-004','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(29,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-005','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(30,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-006','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(31,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-007','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(32,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-008','website','booked','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(33,2,1,1,'2026-11-16','09:00:00','10:00:00','KJ-009','walk_in','waiting','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(34,2,1,1,'2026-11-16','14:00:00','15:00:00','KJ-010','walk_in','waiting','',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(37,11,1,1,'2026-11-16','08:00:00','09:00:00','KJ-011','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 17:53:35','2026-11-14 17:53:35'),(38,12,1,1,'2026-11-16','08:00:00','09:00:00','KJ-012','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 17:55:08','2026-11-14 17:55:08'),(39,13,1,1,'2026-11-16','08:00:00','09:00:00','KJ-013','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 18:04:52','2026-11-14 18:04:52'),(40,13,1,1,'2026-11-16','08:00:00','09:00:00','KJ-014','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 18:04:52','2026-11-14 18:04:52'),(41,10,1,1,'2026-11-16','08:00:00','09:00:00','KJ-015','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 21:59:07','2026-11-14 21:59:07'),(42,10,1,1,'2026-11-16','08:00:00','09:00:00','KJ-016','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 22:05:09','2026-11-14 22:05:09'),(43,10,1,1,'2026-11-16','08:00:00','09:00:00','KJ-017','whatsapp','booked','Pendaftaran melalui WhatsApp Chatbot',NULL,NULL,'2026-11-14 22:31:28','2026-11-14 22:31:28');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `old_values` longtext COLLATE utf8mb4_unicode_ci,
  `new_values` longtext COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'ACUPUNCTURE_RECORD_CREATED','acupuncture_medical_records',1,NULL,'{\"patient_id\":4,\"visit_date\":\"2026-11-13\",\"acupuncture_points\":\"BL23 (Shenshu), BL40 (Weizhong), GB34 (Yanglingquan)\"}','127.0.0.1','CLI','2026-11-13 12:50:05'),(2,1,'PHYSIO_RECORD_CREATED','physiotherapy_medical_records',1,NULL,'{\"patient_id\":4,\"session_date\":\"2026-11-13\",\"progress_status\":\"membaik_signifikan\",\"pain_score_before\":7,\"pain_score_after\":3}','127.0.0.1','CLI','2026-11-13 12:50:05'),(3,NULL,'CREATE_APPOINTMENT_website','appointment',4,NULL,'{\"booking_code\":\"KJ-20261116-001\",\"queue_number\":\"A-01\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(4,NULL,'CREATE_APPOINTMENT_website','appointment',5,NULL,'{\"booking_code\":\"KJ-20261116-002\",\"queue_number\":\"A-02\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(5,NULL,'CREATE_APPOINTMENT_website','appointment',6,NULL,'{\"booking_code\":\"KJ-20261116-003\",\"queue_number\":\"A-03\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(6,NULL,'CREATE_APPOINTMENT_website','appointment',7,NULL,'{\"booking_code\":\"KJ-004\",\"queue_number\":\"A-04\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(7,NULL,'CREATE_APPOINTMENT_website','appointment',8,NULL,'{\"booking_code\":\"KJ-005\",\"queue_number\":\"A-05\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(8,NULL,'CREATE_APPOINTMENT_website','appointment',9,NULL,'{\"booking_code\":\"KJ-006\",\"queue_number\":\"A-06\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(9,NULL,'CREATE_APPOINTMENT_website','appointment',10,NULL,'{\"booking_code\":\"KJ-007\",\"queue_number\":\"A-07\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(10,NULL,'CREATE_APPOINTMENT_website','appointment',11,NULL,'{\"booking_code\":\"KJ-008\",\"queue_number\":\"A-08\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(11,NULL,'CREATE_APPOINTMENT_walk_in','appointment',12,NULL,'{\"booking_code\":\"KJ-009\",\"queue_number\":\"W-01\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(12,NULL,'CREATE_APPOINTMENT_walk_in','appointment',13,NULL,'{\"booking_code\":\"KJ-010\",\"queue_number\":\"W-02\",\"date\":\"2026-11-16\",\"time\":\"14:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:50:05'),(13,NULL,'CREATE_APPOINTMENT_website','appointment',14,NULL,'{\"booking_code\":\"KJ-20261116-001\",\"queue_number\":\"A-01\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(14,NULL,'CREATE_APPOINTMENT_website','appointment',15,NULL,'{\"booking_code\":\"KJ-20261116-002\",\"queue_number\":\"A-02\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(15,NULL,'CREATE_APPOINTMENT_website','appointment',16,NULL,'{\"booking_code\":\"KJ-20261116-003\",\"queue_number\":\"A-03\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(16,NULL,'CREATE_APPOINTMENT_website','appointment',17,NULL,'{\"booking_code\":\"KJ-004\",\"queue_number\":\"A-04\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(17,NULL,'CREATE_APPOINTMENT_website','appointment',18,NULL,'{\"booking_code\":\"KJ-005\",\"queue_number\":\"A-05\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(18,NULL,'CREATE_APPOINTMENT_website','appointment',19,NULL,'{\"booking_code\":\"KJ-006\",\"queue_number\":\"A-06\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(19,NULL,'CREATE_APPOINTMENT_website','appointment',20,NULL,'{\"booking_code\":\"KJ-007\",\"queue_number\":\"A-07\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(20,NULL,'CREATE_APPOINTMENT_website','appointment',21,NULL,'{\"booking_code\":\"KJ-008\",\"queue_number\":\"A-08\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(21,NULL,'CREATE_APPOINTMENT_walk_in','appointment',22,NULL,'{\"booking_code\":\"KJ-009\",\"queue_number\":\"W-01\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(22,NULL,'CREATE_APPOINTMENT_walk_in','appointment',23,NULL,'{\"booking_code\":\"KJ-010\",\"queue_number\":\"W-02\",\"date\":\"2026-11-16\",\"time\":\"14:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 12:53:43'),(23,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',24,NULL,'{\"booking_code\":\"KJ-20261113-004\",\"queue_number\":\"A-03\",\"date\":\"2026-11-13\",\"time\":\"14:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:00:42'),(24,NULL,'CREATE_APPOINTMENT_website','appointment',25,NULL,'{\"booking_code\":\"KJ-20261116-001\",\"queue_number\":\"A-01\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(25,NULL,'CREATE_APPOINTMENT_website','appointment',26,NULL,'{\"booking_code\":\"KJ-20261116-002\",\"queue_number\":\"A-02\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(26,NULL,'CREATE_APPOINTMENT_website','appointment',27,NULL,'{\"booking_code\":\"KJ-20261116-003\",\"queue_number\":\"A-03\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(27,NULL,'CREATE_APPOINTMENT_website','appointment',28,NULL,'{\"booking_code\":\"KJ-004\",\"queue_number\":\"A-04\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(28,NULL,'CREATE_APPOINTMENT_website','appointment',29,NULL,'{\"booking_code\":\"KJ-005\",\"queue_number\":\"A-05\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(29,NULL,'CREATE_APPOINTMENT_website','appointment',30,NULL,'{\"booking_code\":\"KJ-006\",\"queue_number\":\"A-06\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(30,NULL,'CREATE_APPOINTMENT_website','appointment',31,NULL,'{\"booking_code\":\"KJ-007\",\"queue_number\":\"A-07\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(31,NULL,'CREATE_APPOINTMENT_website','appointment',32,NULL,'{\"booking_code\":\"KJ-008\",\"queue_number\":\"A-08\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(32,NULL,'CREATE_APPOINTMENT_walk_in','appointment',33,NULL,'{\"booking_code\":\"KJ-009\",\"queue_number\":\"W-01\",\"date\":\"2026-11-16\",\"time\":\"09:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(33,NULL,'CREATE_APPOINTMENT_walk_in','appointment',34,NULL,'{\"booking_code\":\"KJ-010\",\"queue_number\":\"W-02\",\"date\":\"2026-11-16\",\"time\":\"14:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:14'),(34,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',35,NULL,'{\"booking_code\":\"KJ-20261113-004\",\"queue_number\":\"A-03\",\"date\":\"2026-11-13\",\"time\":\"14:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:15'),(35,NULL,'CREATE_APPOINTMENT_website','appointment',36,NULL,'{\"booking_code\":\"KJ-20261117-001\",\"queue_number\":\"A-01\",\"date\":\"2026-11-17\",\"time\":\"10:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-13 13:05:15'),(36,1,'ACUPUNCTURE_RECORD_CREATED','acupuncture_medical_records',2,NULL,'{\"patient_id\":9,\"visit_date\":\"2026-11-13\",\"acupuncture_points\":\"BL23 (Shenshu), BL40 (Weizhong), GB34 (Yanglingquan)\"}','127.0.0.1','CLI','2026-11-13 13:09:01'),(37,1,'PHYSIO_RECORD_CREATED','physiotherapy_medical_records',2,NULL,'{\"patient_id\":9,\"session_date\":\"2026-11-13\",\"progress_status\":\"membaik_signifikan\",\"pain_score_before\":7,\"pain_score_after\":3}','127.0.0.1','CLI','2026-11-13 13:09:01'),(38,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',37,NULL,'{\"booking_code\":\"KJ-011\",\"queue_number\":\"A-09\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 17:53:35'),(39,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',38,NULL,'{\"booking_code\":\"KJ-012\",\"queue_number\":\"A-10\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 17:55:08'),(40,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',39,NULL,'{\"booking_code\":\"KJ-013\",\"queue_number\":\"A-11\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 18:04:52'),(41,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',40,NULL,'{\"booking_code\":\"KJ-014\",\"queue_number\":\"A-12\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 18:04:52'),(45,1,'ACUPUNCTURE_RECORD_CREATED','acupuncture_medical_records',4,NULL,'{\"patient_id\":14,\"visit_date\":\"2026-11-14\",\"acupuncture_points\":\"BL23 (Shenshu), BL40 (Weizhong), GB34 (Yanglingquan)\"}','127.0.0.1','CLI','2026-11-14 21:36:46'),(46,1,'PHYSIO_RECORD_CREATED','physiotherapy_medical_records',4,NULL,'{\"patient_id\":14,\"session_date\":\"2026-11-14\",\"progress_status\":\"membaik_signifikan\",\"pain_score_before\":7,\"pain_score_after\":3}','127.0.0.1','CLI','2026-11-14 21:36:46'),(47,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',41,NULL,'{\"booking_code\":\"KJ-015\",\"queue_number\":\"A-13\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 21:59:07'),(48,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',42,NULL,'{\"booking_code\":\"KJ-016\",\"queue_number\":\"A-14\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 22:05:09'),(52,1,'ACUPUNCTURE_RECORD_CREATED','acupuncture_medical_records',6,NULL,'{\"patient_id\":16,\"visit_date\":\"2026-11-14\",\"acupuncture_points\":\"BL23 (Shenshu), BL40 (Weizhong), GB34 (Yanglingquan)\"}','127.0.0.1','CLI','2026-11-14 22:31:17'),(53,1,'PHYSIO_RECORD_CREATED','physiotherapy_medical_records',6,NULL,'{\"patient_id\":16,\"session_date\":\"2026-11-14\",\"progress_status\":\"membaik_signifikan\",\"pain_score_before\":7,\"pain_score_after\":3}','127.0.0.1','CLI','2026-11-14 22:31:17'),(54,NULL,'CREATE_APPOINTMENT_whatsapp','appointment',43,NULL,'{\"booking_code\":\"KJ-017\",\"queue_number\":\"A-15\",\"date\":\"2026-11-16\",\"time\":\"08:00\",\"room_id\":1}','127.0.0.1',NULL,'2026-11-14 22:31:28'),(55,2,'ACUPUNCTURE_RECORD_CREATED','acupuncture_medical_records',7,NULL,'{\"patient_id\":3,\"visit_date\":\"2026-11-15\",\"acupuncture_points\":\"b12\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-15 10:26:57'),(56,3,'PHYSIO_RECORD_CREATED','physiotherapy_medical_records',7,NULL,'{\"patient_id\":3,\"session_date\":\"2026-11-15\",\"progress_status\":\"ada_progres\",\"pain_score_before\":2,\"pain_score_after\":2}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-15 10:28:29');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinic_schedules`
--

DROP TABLE IF EXISTS `clinic_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinic_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `therapist_id` bigint unsigned DEFAULT NULL,
  `day_of_week` tinyint NOT NULL,
  `start_time` time NOT NULL DEFAULT '08:00:00',
  `end_time` time NOT NULL DEFAULT '17:00:00',
  `break_start` time NOT NULL DEFAULT '12:00:00',
  `break_end` time NOT NULL DEFAULT '13:00:00',
  `slot_interval_minutes` int DEFAULT '60',
  `walkin_slots` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `therapist_id` (`therapist_id`),
  CONSTRAINT `clinic_schedules_ibfk_1` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinic_schedules`
--

LOCK TABLES `clinic_schedules` WRITE;
/*!40000 ALTER TABLE `clinic_schedules` DISABLE KEYS */;
INSERT INTO `clinic_schedules` VALUES (1,NULL,1,'08:00:00','17:00:00','12:00:00','13:00:00',60,'[\"14:00\",\"15:00\"]',1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(2,NULL,2,'08:00:00','17:00:00','12:00:00','13:00:00',60,'[\"14:00\",\"15:00\"]',1,'2026-11-13 12:42:58','2026-11-13 13:05:15'),(3,NULL,3,'08:00:00','17:00:00','12:00:00','13:00:00',60,'[\"14:00\",\"15:00\"]',1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(4,NULL,4,'08:00:00','17:00:00','12:00:00','13:00:00',60,'[\"14:00\",\"15:00\"]',1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(5,NULL,5,'08:00:00','17:00:00','12:00:00','13:00:00',60,'[\"14:00\",\"15:00\"]',1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(6,NULL,6,'08:00:00','17:00:00','12:00:00','13:00:00',60,'[\"14:00\",\"15:00\"]',1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(7,NULL,0,'08:00:00','12:00:00','12:00:00','13:00:00',60,'[]',0,'2026-11-13 12:42:58','2026-11-13 12:42:58');
/*!40000 ALTER TABLE `clinic_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinic_services`
--

DROP TABLE IF EXISTS `clinic_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinic_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `duration_minutes` int DEFAULT '60',
  `price` decimal(10,2) DEFAULT '150000.00',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinic_services`
--

LOCK TABLES `clinic_services` WRITE;
/*!40000 ALTER TABLE `clinic_services` DISABLE KEYS */;
INSERT INTO `clinic_services` VALUES (1,'Akupunktur Nyeri Kronis & Saraf Kejepit (HNP)','Terapi tusuk jarum dikombinasikan dengan electro-stimulation dan infrared TDP untuk meredakan kompresi saraf dan spasme otot.',60,200000.00,1,'2026-11-13 12:42:58'),(2,'Akupunktur Rehabilitasi Stroke & Bell\'s Palsy','Stimulasi titik akupunktur motorik dan meridian wajah untuk memulihkan fungsi sensorik serta motorik paska cedera saraf.',60,250000.00,1,'2026-11-13 12:42:58'),(3,'Akupunktur Insomnia, Vertigo & Relaksasi Saraf','Menyeimbangkan sistem saraf otonom (simpatis-parasimpatis) untuk meningkatkan kualitas tidur dalam dan mengatasi pusing berputar.',60,175000.00,1,'2026-11-13 12:42:58'),(4,'Akupunktur Fertilitas & Kesehatan Hormonal','Meningkatkan sirkulasi darah ke organ reproduksi dan menstabilkan regulasi poros hipotalamus-hipofisis-ovarium.',60,225000.00,1,'2026-11-13 12:42:58'),(5,'Akupunktur Kesehatan Umum & Anti-Aging','Detoksifikasi meridian tubuh, melancarkan peredaran Qi (energi vital) dan darah untuk kebugaran tubuh menyeluruh.',60,150000.00,1,'2026-11-13 12:42:58');
/*!40000 ALTER TABLE `clinic_services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned DEFAULT NULL,
  `item_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_type` enum('service','product','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
  `quantity` int NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inv_items_invoice` (`invoice_id`),
  CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-14 22:19:14'),(2,1,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-14 22:19:14'),(3,2,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-14 22:22:47'),(4,2,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-14 22:22:47'),(5,3,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-14 22:25:43'),(6,3,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-14 22:25:43'),(7,4,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-14 22:26:51'),(8,4,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-14 22:26:51'),(9,5,NULL,'Konsultasi & Pemeriksaan Lanjutan','service',1,150000.00,150000.00,'2026-11-14 22:26:51'),(10,6,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-14 22:28:11'),(11,6,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-14 22:28:11'),(12,7,NULL,'Konsultasi & Pemeriksaan Lanjutan','service',1,150000.00,150000.00,'2026-11-14 22:28:11'),(13,8,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-14 22:28:56'),(14,8,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-14 22:28:56'),(15,9,NULL,'Konsultasi & Pemeriksaan Lanjutan','service',1,150000.00,150000.00,'2026-11-14 22:28:56'),(16,10,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-15 08:54:48'),(17,10,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-15 08:54:48'),(18,11,NULL,'Konsultasi & Pemeriksaan Lanjutan','service',1,150000.00,150000.00,'2026-11-15 08:54:48'),(19,12,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-15 10:02:14'),(20,12,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-15 10:02:14'),(21,13,NULL,'Konsultasi & Pemeriksaan Lanjutan','service',1,150000.00,150000.00,'2026-11-15 10:02:14'),(22,14,NULL,'Terapi Akupunktur Medik (Sesi Privat)','service',1,150000.00,150000.00,'2026-11-15 10:42:23'),(23,14,NULL,'Herbal Salep TCM','product',1,50000.00,50000.00,'2026-11-15 10:42:23'),(24,15,NULL,'Konsultasi & Pemeriksaan Lanjutan','service',1,150000.00,150000.00,'2026-11-15 10:42:23');
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `deposit_deducted` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `change_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_status` enum('paid','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `cashier_id` bigint unsigned DEFAULT NULL,
  `cashier_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `idx_invoices_patient` (`patient_id`),
  KEY `idx_invoices_date` (`invoice_date`),
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'NOTA-20261114-0001',15,NULL,'2026-11-14',200000.00,0.00,200000.00,'Deposit',0.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-14 22:19:14','2026-11-14 22:19:14'),(2,'NOTA-20261114-0002',15,NULL,'2026-11-14',200000.00,0.00,200000.00,'Deposit',0.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-14 22:22:47','2026-11-14 22:22:47'),(3,'NOTA-20261114-0003',15,NULL,'2026-11-14',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-14 22:25:43','2026-11-14 22:25:43'),(4,'NOTA-20261114-0004',15,NULL,'2026-11-14',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-14 22:26:51','2026-11-14 22:26:51'),(5,'NOTA-20261114-0005',15,NULL,'2026-11-14',150000.00,0.00,150000.00,'cash',0.00,200000.00,50000.00,'paid','Pembayaran Tunai Pasien',1,'Administrator Kasir','2026-11-14 22:26:51','2026-11-14 22:26:51'),(6,'NOTA-20261114-0006',15,NULL,'2026-11-14',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-14 22:28:11','2026-11-14 22:28:11'),(7,'NOTA-20261114-0007',15,NULL,'2026-11-14',150000.00,0.00,150000.00,'cash',0.00,200000.00,50000.00,'paid','Pembayaran Tunai Pasien',1,'Administrator Kasir','2026-11-14 22:28:11','2026-11-14 22:28:11'),(8,'NOTA-20261114-0008',15,NULL,'2026-11-14',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-14 22:28:56','2026-11-14 22:28:56'),(9,'NOTA-20261114-0009',15,NULL,'2026-11-14',150000.00,0.00,150000.00,'cash',0.00,200000.00,50000.00,'paid','Pembayaran Tunai Pasien',1,'Administrator Kasir','2026-11-14 22:28:56','2026-11-14 22:28:56'),(10,'NOTA-20261115-0001',15,NULL,'2026-11-15',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-15 08:54:48','2026-11-15 08:54:48'),(11,'NOTA-20261115-0002',15,NULL,'2026-11-15',150000.00,0.00,150000.00,'cash',0.00,200000.00,50000.00,'paid','Pembayaran Tunai Pasien',1,'Administrator Kasir','2026-11-15 08:54:48','2026-11-15 08:54:48'),(12,'NOTA-20261115-0003',15,NULL,'2026-11-15',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-15 10:02:14','2026-11-15 10:02:14'),(13,'NOTA-20261115-0004',15,NULL,'2026-11-15',150000.00,0.00,150000.00,'cash',0.00,200000.00,50000.00,'paid','Pembayaran Tunai Pasien',1,'Administrator Kasir','2026-11-15 10:02:14','2026-11-15 10:02:14'),(14,'NOTA-20261115-0005',15,NULL,'2026-11-15',200000.00,0.00,200000.00,'deposit',200000.00,200000.00,0.00,'paid','Tindakan Akupunktur & Jarum Steril',1,'Administrator Kasir','2026-11-15 10:42:23','2026-11-15 10:42:23'),(15,'NOTA-20261115-0006',15,NULL,'2026-11-15',150000.00,0.00,150000.00,'cash',0.00,200000.00,50000.00,'paid','Pembayaran Tunai Pasien',1,'Administrator Kasir','2026-11-15 10:42:23','2026-11-15 10:42:23');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `recipient_phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'whatsapp',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `appointment_id` (`appointment_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_usages`
--

DROP TABLE IF EXISTS `package_usages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `package_usages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_package_id` bigint unsigned NOT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `session_number` int NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `used_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_package_usages_pkg` (`patient_package_id`),
  KEY `idx_package_usages_patient` (`patient_id`),
  KEY `appointment_id` (`appointment_id`),
  KEY `used_by` (`used_by`),
  CONSTRAINT `package_usages_ibfk_1` FOREIGN KEY (`patient_package_id`) REFERENCES `patient_packages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `package_usages_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `package_usages_ibfk_3` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `package_usages_ibfk_4` FOREIGN KEY (`used_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_usages`
--

LOCK TABLES `package_usages` WRITE;
/*!40000 ALTER TABLE `package_usages` DISABLE KEYS */;
/*!40000 ALTER TABLE `package_usages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient_deposits`
--

DROP TABLE IF EXISTS `patient_deposits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient_deposits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `transaction_type` enum('topup','payment_deduction','refund','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `balance_before` decimal(12,2) NOT NULL DEFAULT '0.00',
  `balance_after` decimal(12,2) NOT NULL DEFAULT '0.00',
  `invoice_id` bigint unsigned DEFAULT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_patient_deposits_pid` (`patient_id`),
  KEY `idx_patient_deposits_created` (`created_at`),
  CONSTRAINT `patient_deposits_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient_deposits`
--

LOCK TABLES `patient_deposits` WRITE;
/*!40000 ALTER TABLE `patient_deposits` DISABLE KEYS */;
INSERT INTO `patient_deposits` VALUES (1,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:12:09'),(2,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:19:14'),(3,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:22:47'),(4,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:25:43'),(5,15,'payment_deduction',200000.00,2000000.00,1800000.00,3,'deposit','Pembayaran E-Nota: NOTA-20261114-0003',1,'2026-11-14 22:25:43'),(6,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:26:51'),(7,15,'payment_deduction',200000.00,2000000.00,1800000.00,4,'deposit','Pembayaran E-Nota: NOTA-20261114-0004',1,'2026-11-14 22:26:51'),(8,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:28:11'),(9,15,'payment_deduction',200000.00,2000000.00,1800000.00,6,'deposit','Pembayaran E-Nota: NOTA-20261114-0006',1,'2026-11-14 22:28:11'),(10,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-14 22:28:56'),(11,15,'payment_deduction',200000.00,2000000.00,1800000.00,8,'deposit','Pembayaran E-Nota: NOTA-20261114-0008',1,'2026-11-14 22:28:56'),(12,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-15 08:54:48'),(13,15,'payment_deduction',200000.00,2000000.00,1800000.00,10,'deposit','Pembayaran E-Nota: NOTA-20261115-0001',1,'2026-11-15 08:54:48'),(14,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-15 10:02:14'),(15,15,'payment_deduction',200000.00,2000000.00,1800000.00,12,'deposit','Pembayaran E-Nota: NOTA-20261115-0003',1,'2026-11-15 10:02:14'),(16,15,'topup',2000000.00,0.00,2000000.00,NULL,'Transfer Bank','Deposit paket 10 sesi dari M-Banking BCA',1,'2026-11-15 10:42:23'),(17,15,'payment_deduction',200000.00,2000000.00,1800000.00,14,'deposit','Pembayaran E-Nota: NOTA-20261115-0005',1,'2026-11-15 10:42:23');
/*!40000 ALTER TABLE `patient_deposits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient_packages`
--

DROP TABLE IF EXISTS `patient_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `package_id` bigint unsigned DEFAULT NULL,
  `package_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_sessions` int NOT NULL,
  `used_sessions` int NOT NULL DEFAULT '0',
  `remaining_sessions` int NOT NULL,
  `price_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tunai',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `purchase_date` date NOT NULL,
  `expired_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_patient_packages_patient` (`patient_id`),
  KEY `idx_patient_packages_status` (`status`),
  KEY `package_id` (`package_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `patient_packages_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_packages_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `treatment_packages` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_packages_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient_packages`
--

LOCK TABLES `patient_packages` WRITE;
/*!40000 ALTER TABLE `patient_packages` DISABLE KEYS */;
/*!40000 ALTER TABLE `patient_packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `nik` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'L',
  `birth_date` date DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `deposit_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `medical_history` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_patients_phone` (`phone`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (1,6,'3171012345670001','Budi Santoso','081234567801','L','1981-05-14','Jl. Kebayoran Baru No. 12, Jakarta Selatan',0.00,'Riwayat nyeri punggung bawah kronis sejak 2024','2026-11-13 12:42:58','2026-11-13 12:42:58'),(2,NULL,'3171012345670002','Siti Nurhaliza','081234567802','P','1988-11-20','Jl. Cilandak Barat No. 45, Jakarta Selatan',0.00,'Migrain berulang dan gangguan insomnia','2026-11-13 12:42:58','2026-11-13 12:42:58'),(3,10,'3171012345670003','Ahmad Fauzi','081234567803','L','1974-03-10','Jl. Fatmawati No. 88, Jakarta Selatan',0.00,'Rehabilitasi paska stroke ringan tangan kanan','2026-11-13 12:42:58','2026-11-15 10:47:40'),(10,NULL,NULL,'Aveline Ong','6285825110090','L',NULL,NULL,0.00,NULL,'2026-11-14 17:24:22','2026-11-14 17:24:22'),(11,NULL,NULL,'Dewi Sartika','628982123264','L',NULL,NULL,0.00,NULL,'2026-11-14 17:53:35','2026-11-14 17:53:35'),(12,NULL,NULL,'Dewi Sartika','628989370972','L',NULL,NULL,0.00,NULL,'2026-11-14 17:55:08','2026-11-14 17:55:08'),(13,NULL,NULL,'Siti Rahma','628955744063','L',NULL,NULL,0.00,NULL,'2026-11-14 18:04:52','2026-11-14 18:04:52'),(15,NULL,'3578000000000001','Pasien Test Deposit','081999888777','L','1990-05-15','Jl. Test Kasir No. 12',1800000.00,NULL,'2026-11-14 22:12:09','2026-11-15 10:42:23');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `physiotherapy_medical_records`
--

DROP TABLE IF EXISTS `physiotherapy_medical_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `physiotherapy_medical_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `acupuncture_record_id` bigint unsigned DEFAULT NULL,
  `physio_user_id` bigint unsigned NOT NULL,
  `session_date` date NOT NULL,
  `session_number` int DEFAULT '1',
  `pain_score_before` int DEFAULT NULL,
  `pain_score_after` int DEFAULT NULL,
  `rom_mmt_notes` text COLLATE utf8mb4_unicode_ci,
  `therapy_given` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `progress_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ada_progres',
  `progress_notes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `home_exercise_program` text COLLATE utf8mb4_unicode_ci,
  `next_control_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_physio_patient_date` (`patient_id`,`session_date`),
  KEY `appointment_id` (`appointment_id`),
  KEY `acupuncture_record_id` (`acupuncture_record_id`),
  KEY `physio_user_id` (`physio_user_id`),
  CONSTRAINT `physiotherapy_medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `physiotherapy_medical_records_ibfk_2` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `physiotherapy_medical_records_ibfk_3` FOREIGN KEY (`acupuncture_record_id`) REFERENCES `acupuncture_medical_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `physiotherapy_medical_records_ibfk_4` FOREIGN KEY (`physio_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `physiotherapy_medical_records`
--

LOCK TABLES `physiotherapy_medical_records` WRITE;
/*!40000 ALTER TABLE `physiotherapy_medical_records` DISABLE KEYS */;
INSERT INTO `physiotherapy_medical_records` VALUES (7,3,NULL,7,3,'2026-11-15',1,2,2,'tes','TENS / Stimulasi Listrik — tes','ada_progres','tes','tes',NULL,'2026-11-15 10:28:29','2026-11-15 10:28:29');
/*!40000 ALTER TABLE `physiotherapy_medical_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assistant_medical_records`
--

DROP TABLE IF EXISTS `assistant_medical_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assistant_medical_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `assistant_user_id` bigint unsigned NOT NULL,
  `record_date` date NOT NULL,
  `systolic` int DEFAULT NULL,
  `diastolic` int DEFAULT NULL,
  `pulse_rate` int DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `spo2` int DEFAULT NULL,
  `weight_kg` decimal(5,1) DEFAULT NULL,
  `height_cm` decimal(5,1) DEFAULT NULL,
  `chief_complaint` text COLLATE utf8mb4_unicode_ci,
  `triage_notes` text COLLATE utf8mb4_unicode_ci,
  `prepared_modalities` text COLLATE utf8mb4_unicode_ci,
  `tasks_checklist` text COLLATE utf8mb4_unicode_ci,
  `service_start_time` datetime DEFAULT NULL,
  `service_end_time` datetime DEFAULT NULL,
  `duration_minutes` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_asst_pat_date` (`patient_id`,`record_date`),
  KEY `idx_asst_appt` (`appointment_id`),
  KEY `idx_asst_user` (`assistant_user_id`),
  KEY `idx_asst_date` (`record_date`),
  CONSTRAINT `assistant_medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assistant_medical_records_ibfk_2` FOREIGN KEY (`assistant_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `queue_settings`
--

DROP TABLE IF EXISTS `queue_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `queue_settings` (
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `queue_settings`
--

LOCK TABLES `queue_settings` WRITE;
/*!40000 ALTER TABLE `queue_settings` DISABLE KEYS */;
INSERT INTO `queue_settings` VALUES ('active_therapist_id','1',NULL,'2026-11-13 13:05:15'),('attendance_radius_meters','150','System Setting','2026-11-13 12:42:59'),('attendance_strict_geofence','0','System Setting','2026-11-13 12:42:59'),('attendance_work_end','17:00','System Setting','2026-11-13 12:42:59'),('attendance_work_start','08:00','System Setting','2026-11-13 12:42:59'),('break_end','13:00','System Setting','2026-11-13 12:42:59'),('break_start','12:00','System Setting','2026-11-13 12:42:59'),('clinic_address','Jl. Terapi Medika No. 88, Kebayoran Baru, Jakarta Selatan','System Setting','2026-11-13 12:42:59'),('clinic_email','info@klinikakupunktur.com','System Setting','2026-11-13 12:42:59'),('clinic_latitude','-7.978000','System Setting','2026-11-13 12:42:59'),('clinic_longitude','112.623000','System Setting','2026-11-13 12:42:59'),('clinic_name','Klinik Akupunktur Sehat Holistik','System Setting','2026-11-13 12:42:59'),('clinic_phone','081803881011','System Setting','2026-11-13 12:42:59'),('fonnte_token','',NULL,'2026-11-14 17:49:56'),('max_advance_booking_days','14','System Setting','2026-11-13 12:42:59'),('operational_end','17:00','System Setting','2026-11-13 12:42:59'),('operational_start','08:00','System Setting','2026-11-13 12:42:59'),('quota_online_per_slot','8','Clinic Setting','2026-11-13 21:30:38'),('reminder_batch_limit','8','Clinic Setting','2026-11-14 17:49:56'),('reminder_hours_before','12','Clinic Setting','2026-11-14 17:49:56'),('slot_interval_minutes','60','System Setting','2026-11-13 12:42:59'),('therapist_name','dr. Hendra Kusuma, Sp.Ak','System Setting','2026-11-13 12:42:59'),('therapist_title','Dokter Spesialis Akupunktur Medik','System Setting','2026-11-13 12:42:59'),('walkin_release_hours','2','System Setting','2026-11-13 12:42:59'),('walkin_slots','[\"14:00\",\"15:00\"]','System Setting','2026-11-13 12:42:59'),('whatsapp_access_token','EAAGk38b...META_CLOUD_API_ACCESS_TOKEN','System Setting','2026-11-14 17:49:56'),('whatsapp_admin_number','6281234567890','System Setting','2026-11-13 12:42:59'),('whatsapp_api_version','v21.0','System Setting','2026-11-14 17:49:56'),('whatsapp_app_secret','a9f8b7c6d5e4f3a2b1c0d9e8f7a6b5c4','System Setting','2026-11-14 17:49:56'),('whatsapp_bot_active','1','System Setting','2026-11-14 17:49:56'),('whatsapp_business_account_id','204859603928174','System Setting','2026-11-14 17:49:56'),('whatsapp_human_handover','0','System Setting','2026-11-13 12:42:59'),('whatsapp_mode','fonnte','System Setting','2026-11-14 17:49:56'),('whatsapp_phone_number_id','104857692736184','System Setting','2026-11-14 17:49:56'),('whatsapp_ui_updated','1',NULL,'2026-11-14 17:49:56'),('whatsapp_verify_token','KLINIK_AKUPUNKTUR_VERIFY_TOKEN_2026','System Setting','2026-11-14 17:49:56');
/*!40000 ALTER TABLE `queue_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `queues`
--

DROP TABLE IF EXISTS `queues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `queues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `queue_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue_date` date NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'waiting',
  `called_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_queues_date_status` (`queue_date`,`status`),
  KEY `appointment_id` (`appointment_id`),
  CONSTRAINT `queues_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `queues`
--

LOCK TABLES `queues` WRITE;
/*!40000 ALTER TABLE `queues` DISABLE KEYS */;
INSERT INTO `queues` VALUES (1,1,'A-01','2026-11-13','waiting',NULL,NULL,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(2,2,'A-02','2026-11-13','in_progress',NULL,NULL,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(3,3,'W-01','2026-11-13','completed',NULL,'2026-11-15 10:26:57','2026-11-13 12:42:59','2026-11-15 10:26:57'),(25,25,'A-01','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(26,26,'A-02','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(27,27,'A-03','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(28,28,'A-04','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(29,29,'A-05','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(30,30,'A-06','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(31,31,'A-07','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(32,32,'A-08','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(33,33,'W-01','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(34,34,'W-02','2026-11-16','waiting',NULL,NULL,'2026-11-13 13:05:14','2026-11-13 13:05:14'),(37,37,'A-09','2026-11-16','waiting',NULL,NULL,'2026-11-14 17:53:35','2026-11-14 17:53:35'),(38,38,'A-10','2026-11-16','waiting',NULL,NULL,'2026-11-14 17:55:08','2026-11-14 17:55:08'),(39,39,'A-11','2026-11-16','waiting',NULL,NULL,'2026-11-14 18:04:52','2026-11-14 18:04:52'),(40,40,'A-12','2026-11-16','waiting',NULL,NULL,'2026-11-14 18:04:52','2026-11-14 18:04:52'),(41,41,'A-13','2026-11-16','waiting',NULL,NULL,'2026-11-14 21:59:07','2026-11-14 21:59:07'),(42,42,'A-14','2026-11-16','waiting',NULL,NULL,'2026-11-14 22:05:09','2026-11-14 22:05:09'),(43,43,'A-15','2026-11-16','waiting',NULL,NULL,'2026-11-14 22:31:28','2026-11-14 22:31:28');
/*!40000 ALTER TABLE `queues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_attendances`
--

DROP TABLE IF EXISTS `staff_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `attendance_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'clock_in',
  `recorded_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `accuracy_meters` int DEFAULT NULL,
  `distance_meters` int DEFAULT NULL,
  `is_within_radius` tinyint DEFAULT '1',
  `location_address` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'present',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `device_info` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_staff_att_unique_daily` (`user_id`,`attendance_date`,`attendance_type`),
  KEY `idx_staff_att_user_date` (`user_id`,`attendance_date`),
  KEY `idx_staff_att_date` (`attendance_date`),
  CONSTRAINT `staff_attendances_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_attendances`
--

LOCK TABLES `staff_attendances` WRITE;
/*!40000 ALTER TABLE `staff_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `therapists`
--

DROP TABLE IF EXISTS `therapists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `therapists` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sip_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `therapists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `therapists`
--

LOCK TABLES `therapists` WRITE;
/*!40000 ALTER TABLE `therapists` DISABLE KEYS */;
INSERT INTO `therapists` VALUES (1,2,'dr. Lenny Tandya, Sp.Ak','Dokter Spesialis Akupunktur Medik & Pengobatan Komplementer','SIP.446/123/DISKES/2022','Praktisi Akupunktur Medis berpengalaman lebih dari 12 tahun menangani terapi nyeri syaraf, pasca-stroke, insomnia, fertilitas, dan Bell\'s palsy dengan jarum steril sekali pakai.',1,'2026-11-13 12:42:58','2026-11-13 12:42:58');
/*!40000 ALTER TABLE `therapists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `treatment_packages`
--

DROP TABLE IF EXISTS `treatment_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `treatment_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `package_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_sessions` int NOT NULL DEFAULT '5',
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `validity_days` int NOT NULL DEFAULT '180',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `treatment_packages`
--

LOCK TABLES `treatment_packages` WRITE;
/*!40000 ALTER TABLE `treatment_packages` DISABLE KEYS */;
INSERT INTO `treatment_packages` VALUES (1,'Paket Terapi Akupunktur Medik (5 Sesi)',5,750000.00,90,'Paket terapi akupunktur dasar untuk keluhan akut atau relaksasi (Masa berlaku 3 bulan).',1,'2026-11-13 12:44:11','2026-11-13 12:44:11'),(2,'Paket Akupunktur Intensif Bebas Nyeri (10 Sesi)',10,1400000.00,180,'Paket 10 sesi lengkap untuk pemulihan optimal saraf & sendi. Hemat tarif 1 sesi (Masa berlaku 6 bulan).',1,'2026-11-13 12:44:11','2026-11-13 12:44:11'),(3,'Paket Kombinasi Akupunktur & Fisioterapi (10 Sesi)',10,2200000.00,180,'Terapi komprehensif akupunktur spesialis + kontrol perkembangan fisioterapi (Masa berlaku 6 bulan).',1,'2026-11-13 12:44:11','2026-11-13 12:44:11');
/*!40000 ALTER TABLE `treatment_packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `treatment_rooms`
--

DROP TABLE IF EXISTS `treatment_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `treatment_rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `room_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `capacity` int DEFAULT '1',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_code` (`room_code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `treatment_rooms`
--

LOCK TABLES `treatment_rooms` WRITE;
/*!40000 ALTER TABLE `treatment_rooms` DISABLE KEYS */;
INSERT INTO `treatment_rooms` VALUES 
(1,'Bed 01 (Lotus)','BED-01','Bed elektrik ergonomis, lampu inframerah TDP, electro-acupuncture stimulator.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(2,'Bed 02 (Bambu)','BED-02','Bed terapi empuk dengan pemanas matras, diffuser aromaterapi relaksasi, dan jarum steril filiform.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(3,'Bed 03 (VIP Ginseng)','BED-03','Ruang privat eksklusif dengan smart reclining bed, musik relaksasi meditasi, dan HEPA filter ultraviolet.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(4,'Bed 04 (Melati)','BED-04','Bed terapi akupunktur & komplementer steril higienis.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(5,'Bed 05 (Lavender)','BED-05','Bed terapi akupunktur & komplementer steril higienis.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(6,'Bed 06 (Cendana)','BED-06','Bed terapi akupunktur & komplementer steril higienis.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(7,'Bed 07 (Kenanga)','BED-07','Bed terapi akupunktur & komplementer steril higienis.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58'),
(8,'Bed 08 (Kemuning)','BED-08','Bed terapi akupunktur & komplementer steril higienis.',1,1,'2026-11-13 12:42:58','2026-11-13 12:42:58');
/*!40000 ALTER TABLE `treatment_rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'patient',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator Klinik','admin@klinik.com','$2y$12$nqjwHEwH6syiXxeI5b0/SuXp3J0dtraTuw3d8ffdk26I5NH0y00jG','admin','081234567890',NULL,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(2,'dr. Lenny Tandya, Sp.Ak','dokter@klinik.com','$2y$12$NoZIeR/uHgNmPZljIwTUFuxEDyB15AziInPSHoB0QyIynjdOvoxM2','dokter','081234567893',NULL,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(3,'Bima Pratama, S.Ft','fisio@klinik.com','$2y$12$G2rZDKzIJB.Zew7923lA0uXUY.OgGXwK/9YeZ.rhKThJUlJl5dQL2','fisio','081234567894',NULL,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(4,'Rina Wijaya (Resepsionis)','petugas@klinik.com','$2y$12$fFH2keHie/OhBL.uxfqc8e1YFGjLQ4nJlTSN0JR8REQTHyb/P/ivC','receptionist','081234567891',NULL,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(5,'Dewi Lestari (Petugas Absensi)','staf@klinik.com','$2y$12$fFH2keHie/OhBL.uxfqc8e1YFGjLQ4nJlTSN0JR8REQTHyb/P/ivC','petugas','081234567892',NULL,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(6,'Budi Santoso (Pasien)','pasien@gmail.com','$2y$12$AswpZ0U/bU1ps4j0QxeWtOc.oGct2scB0xTm/BbUcg6omTCmC7gQC','patient','081234567801',NULL,'2026-11-13 12:42:58','2026-11-13 12:42:58'),(10,'Ahmad Fauzi','ahmadfauzi@gmail.com','$2y$12$/ur04CCTpULLcE0UbvnKH.7ZDVDgJzQlX0i5aNYhjAE.v2nUBx2gq','patient','081234567803',NULL,'2026-11-15 10:47:40','2026-11-15 10:47:40'),(11,'Ahmad Fauzi, S.Ft','ahmad.fauzi@klinik.com','$2y$12$VqFpRNp7M02nmIRJ391K3OFKQ/CGQE9PI84w21Wk5KxZhtRhtuSjW','fisio','081234567833',NULL,'2026-11-15 10:47:40','2026-11-15 10:47:40'),(12,'Siti Rahayu, A.Md.Kep','asisten@klinik.com','$2y$12$fFH2keHie/OhBL.uxfqc8e1YFGjLQ4nJlTSN0JR8REQTHyb/P/ivC','asisten','081234567895',NULL,'2026-11-19 07:50:00','2026-11-19 07:50:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `whatsapp_conversations`
--

DROP TABLE IF EXISTS `whatsapp_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `whatsapp_conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `phone_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_state` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MAIN_MENU',
  `state_data` longtext COLLATE utf8mb4_unicode_ci,
  `is_bot_active` tinyint(1) DEFAULT '1',
  `last_interaction_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone_number` (`phone_number`),
  KEY `idx_wa_conv_phone` (`phone_number`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `whatsapp_conversations`
--

LOCK TABLES `whatsapp_conversations` WRITE;
/*!40000 ALTER TABLE `whatsapp_conversations` DISABLE KEYS */;
INSERT INTO `whatsapp_conversations` VALUES (1,'6281234567802','MAIN_MENU',NULL,1,'2026-11-13 15:13:57','2026-11-13 12:50:04','2026-11-13 15:13:57'),(2,'6281234567801','MAIN_MENU',NULL,1,'2026-11-13 13:05:15','2026-11-13 12:50:05','2026-11-13 13:05:15'),(10,'628982123264','MAIN_MENU','{\"_msg_timestamps\":[1794653615,1794653615,1794653615,1794653615,1794653615]}',1,'2026-11-14 17:53:35','2026-11-14 17:53:35','2026-11-14 17:53:35'),(11,'628989370972','MAIN_MENU','{\"_msg_timestamps\":[1794653708,1794653708,1794653708,1794653708,1794653708]}',1,'2026-11-14 17:55:08','2026-11-14 17:55:08','2026-11-14 17:55:08'),(12,'628813120122','MAIN_MENU','{\"wa_profile_name\":\"ongkie\",\"_msg_timestamps\":[1794653724]}',1,'2026-11-14 17:55:24','2026-11-14 17:55:24','2026-11-14 17:55:24'),(13,'628955744063','MAIN_MENU','{\"_msg_timestamps\":[1794654292,1794654292,1794654292,1794654292,1794654292,1794654292,1794654292,1794654292,1794654292,1794654292]}',1,'2026-11-14 18:04:52','2026-11-14 18:04:52','2026-11-14 18:04:52'),(16,'6285825110090','MAIN_MENU','{\"_msg_timestamps\":[1794670288,1794670288,1794670288,1794670288]}',1,'2026-11-14 22:31:28','2026-11-14 22:31:28','2026-11-14 22:31:28');
/*!40000 ALTER TABLE `whatsapp_conversations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `whatsapp_message_templates`
--

DROP TABLE IF EXISTS `whatsapp_message_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `whatsapp_message_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `template_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UTILITY',
  `language` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'id',
  `body_content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `variables` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `template_key` (`template_key`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `whatsapp_message_templates`
--

LOCK TABLES `whatsapp_message_templates` WRITE;
/*!40000 ALTER TABLE `whatsapp_message_templates` DISABLE KEYS */;
INSERT INTO `whatsapp_message_templates` VALUES (1,'Konfirmasi Pendaftaran Booking','booking_confirmation','UTILITY','id','Halo *{patient_name}*,\n\nPendaftaran tindakan akupunktur Anda di *{clinic_name}* telah BERHASIL dikonfirmasi:\n\n📋 *No. Antrean:* {queue_number}\n🏷️ *Kode Booking:* {booking_code}\n👨‍⚕️ *Terapis:* {therapist_name}\n📅 *Tanggal:* {date}\n⏰ *Jam:* {time} WIB\n🏥 *Ruangan:* {room_name}\n🔖 *Kanal:* {registration_source}\n\n⚠️ *Petunjuk Persiapan:*\n1. Jangan perut kosong (makan ringan 1-2 jam sebelum terapi).\n2. Kenakan pakaian longgar dan nyaman.\n3. Harap hadir 10-15 menit sebelum jadwal untuk check-in.\n\nTautan Cek Status / QR Check-in:\n{tracking_link}\n\nTerima kasih, semoga lekas sehat!',NULL,1,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(2,'Pengingat Jadwal (H-1)','appointment_reminder','UTILITY','id','Halo *{patient_name}*,\n\nMengingatkan kembali jadwal tindakan akupunktur Anda besok di *{clinic_name}*:\n\n📅 *Tanggal:* {date}\n⏰ *Jam:* {time} WIB\n🏥 *Ruangan:* {room_name}\n👨‍⚕️ *Terapis:* {therapist_name}\n\nKode Booking: *{booking_code}* (Antrean: *{queue_number}*).\nHarap hadir tepat waktu. Jika berhalangan hadir, silakan balas chat ini untuk pembatalan/reschedule.',NULL,1,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(3,'Panggilan Antrean ke Ruangan','queue_called','UTILITY','id','📢 *PANGGILAN ANTREAN*\n\nPasien *{patient_name}* dengan nomor antrean *{queue_number}*, silakan menuju *{room_name}* sekarang. Dokter terapis *{therapist_name}* sudah siap melayani Anda.',NULL,1,'2026-11-13 12:42:59','2026-11-13 12:42:59'),(4,'Pembatalan Jadwal','booking_cancellation','UTILITY','id','Halo *{patient_name}*,\n\nJadwal booking akupunktur Anda *{booking_code}* pada tanggal {date} pukul {time} WIB telah *DIBATALKAN*.\n\nAlasan: {cancellation_reason}\n\nSlot telah dibuka kembali untuk pasien lain. Silakan mendaftar ulang di hari lain jika diperlukan. Terima kasih.',NULL,1,'2026-11-13 12:42:59','2026-11-13 12:42:59');
/*!40000 ALTER TABLE `whatsapp_message_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `whatsapp_messages`
--

DROP TABLE IF EXISTS `whatsapp_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `whatsapp_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned DEFAULT NULL,
  `phone_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inbound',
  `message_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `message_body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `meta_message_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wa_messages_phone` (`phone_number`),
  KEY `conversation_id` (`conversation_id`),
  CONSTRAINT `whatsapp_messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `whatsapp_conversations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=136 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `whatsapp_messages`
--

LOCK TABLES `whatsapp_messages` WRITE;
/*!40000 ALTER TABLE `whatsapp_messages` DISABLE KEYS */;
INSERT INTO `whatsapp_messages` VALUES (1,NULL,'081234567801','outbound','text','Pendaftaran Anda di Klinik Akupunktur berhasil! Kode: KJ-001 (A-01) jam 09:00 WIB.','delivered',NULL,NULL,'2026-11-13 12:42:59'),(2,NULL,'081234567802','inbound','text','1','received',NULL,NULL,'2026-11-13 12:42:59'),(3,NULL,'081234567802','outbound','text','Pendaftaran Anda berhasil via WhatsApp! Kode: KJ-002 (A-02) jam 10:00 WIB.','delivered',NULL,NULL,'2026-11-13 12:42:59'),(4,1,'6281234567802','outbound','text','🎉 *PEMBELIAN PAKET TERAPI BERHASIL*\n\nHalo *Siti Nurhaliza*,\nTerima kasih telah mempercayakan perawatan kesehatan Anda kepada *Klinik Akupunktur Sehat Holistik*.\n\n📋 *Detail Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Total Kuota: *6 Sesi Tindakan*\n• Sisa Kuota: *6 Sesi*\n• Masa Berlaku s/d: *13/03/2027*\n\nSetiap kali Anda berkunjung dan melakukan terapi, kuota akan terpotong secara otomatis tanpa perlu pembayaran harian.\n\n_Klinik Dr. Lenny Tandya • Spesialis Akupunktur Medik & Pengobatan Komplementer_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83c\\udf89 *PEMBELIAN PAKET TERAPI BERHASIL*\\n\\nHalo *Siti Nurhaliza*,\\nTerima kasih telah mempercayakan perawatan kesehatan Anda kepada *Klinik Akupunktur Sehat Holistik*.\\n\\n\\ud83d\\udccb *Detail Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Total Kuota: *6 Sesi Tindakan*\\n\\u2022 Sisa Kuota: *6 Sesi*\\n\\u2022 Masa Berlaku s\\/d: *13\\/03\\/2027*\\n\\nSetiap kali Anda berkunjung dan melakukan terapi, kuota akan terpotong secara otomatis tanpa perlu pembayaran harian.\\n\\n_Klinik Dr. Lenny Tandya \\u2022 Spesialis Akupunktur Medik & Pengobatan Komplementer_\"}}','2026-11-13 12:50:04'),(5,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-1 dari 6*\n• Sisa Kuota Sesi: *5 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-1 dari 6*\\n\\u2022 Sisa Kuota Sesi: *5 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 12:50:04'),(6,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-2 dari 6*\n• Sisa Kuota Sesi: *4 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-2 dari 6*\\n\\u2022 Sisa Kuota Sesi: *4 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 12:50:04'),(7,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-3 dari 6*\n• Sisa Kuota Sesi: *3 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-3 dari 6*\\n\\u2022 Sisa Kuota Sesi: *3 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 12:50:04'),(8,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-4 dari 6*\n• Sisa Kuota Sesi: *2 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-4 dari 6*\\n\\u2022 Sisa Kuota Sesi: *2 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 12:50:04'),(9,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-5 dari 6*\n• Sisa Kuota Sesi: *1 Sesi Tersedia*\n\n⚠️ *Pengingat:* Kuota paket Anda tersisa *1 sesi lagi*. Anda dapat berkonsultasi dengan dokter atau staf resepsionis kami untuk perpanjangan paket berikutnya.\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-5 dari 6*\\n\\u2022 Sisa Kuota Sesi: *1 Sesi Tersedia*\\n\\n\\u26a0\\ufe0f *Pengingat:* Kuota paket Anda tersisa *1 sesi lagi*. Anda dapat berkonsultasi dengan dokter atau staf resepsionis kami untuk perpanjangan paket berikutnya.\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 12:50:04'),(10,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-6 dari 6*\n• Sisa Kuota Sesi: *0 Sesi Tersedia*\n\n🌟 *Selamat!* Seluruh 6 sesi paket terapi Anda telah tuntas terlaksana. Semoga hasil terapi memberikan kesembuhan dan kebugaran maksimal untuk Anda.\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-6 dari 6*\\n\\u2022 Sisa Kuota Sesi: *0 Sesi Tersedia*\\n\\n\\ud83c\\udf1f *Selamat!* Seluruh 6 sesi paket terapi Anda telah tuntas terlaksana. Semoga hasil terapi memberikan kesembuhan dan kebugaran maksimal untuk Anda.\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 12:50:04'),(11,2,'6281234567801','outbound','text','Halo, ini uji coba pesan WhatsApp Cloud API','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567801\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Halo, ini uji coba pesan WhatsApp Cloud API\"}}','2026-11-13 12:50:05'),(18,2,'6281234567801','outbound','text','Halo, ini uji coba pesan WhatsApp Cloud API','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567801\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Halo, ini uji coba pesan WhatsApp Cloud API\"}}','2026-11-13 12:53:43'),(35,2,'6281234567801','outbound','text','Halo, ini uji coba pesan WhatsApp Cloud API','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567801\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Halo, ini uji coba pesan WhatsApp Cloud API\"}}','2026-11-13 13:05:15'),(59,1,'6281234567802','outbound','text','🎉 *PEMBELIAN PAKET TERAPI BERHASIL*\n\nHalo *Siti Nurhaliza*,\nTerima kasih telah mempercayakan perawatan kesehatan Anda kepada *Klinik Akupunktur Sehat Holistik*.\n\n📋 *Detail Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Total Kuota: *6 Sesi Tindakan*\n• Sisa Kuota: *6 Sesi*\n• Masa Berlaku s/d: *13/03/2027*\n\nSetiap kali Anda berkunjung dan melakukan terapi, kuota akan terpotong secara otomatis tanpa perlu pembayaran harian.\n\n_Klinik Dr. Lenny Tandya • Spesialis Akupunktur Medik & Pengobatan Komplementer_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83c\\udf89 *PEMBELIAN PAKET TERAPI BERHASIL*\\n\\nHalo *Siti Nurhaliza*,\\nTerima kasih telah mempercayakan perawatan kesehatan Anda kepada *Klinik Akupunktur Sehat Holistik*.\\n\\n\\ud83d\\udccb *Detail Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Total Kuota: *6 Sesi Tindakan*\\n\\u2022 Sisa Kuota: *6 Sesi*\\n\\u2022 Masa Berlaku s\\/d: *13\\/03\\/2027*\\n\\nSetiap kali Anda berkunjung dan melakukan terapi, kuota akan terpotong secara otomatis tanpa perlu pembayaran harian.\\n\\n_Klinik Dr. Lenny Tandya \\u2022 Spesialis Akupunktur Medik & Pengobatan Komplementer_\"}}','2026-11-13 13:08:09'),(60,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-1 dari 6*\n• Sisa Kuota Sesi: *5 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-1 dari 6*\\n\\u2022 Sisa Kuota Sesi: *5 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 13:08:09'),(61,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-2 dari 6*\n• Sisa Kuota Sesi: *4 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-2 dari 6*\\n\\u2022 Sisa Kuota Sesi: *4 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 13:08:09'),(62,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-3 dari 6*\n• Sisa Kuota Sesi: *3 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-3 dari 6*\\n\\u2022 Sisa Kuota Sesi: *3 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 13:08:09'),(63,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-4 dari 6*\n• Sisa Kuota Sesi: *2 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-4 dari 6*\\n\\u2022 Sisa Kuota Sesi: *2 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 13:08:09'),(64,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-5 dari 6*\n• Sisa Kuota Sesi: *1 Sesi Tersedia*\n\n⚠️ *Pengingat:* Kuota paket Anda tersisa *1 sesi lagi*. Anda dapat berkonsultasi dengan dokter atau staf resepsionis kami untuk perpanjangan paket berikutnya.\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-5 dari 6*\\n\\u2022 Sisa Kuota Sesi: *1 Sesi Tersedia*\\n\\n\\u26a0\\ufe0f *Pengingat:* Kuota paket Anda tersisa *1 sesi lagi*. Anda dapat berkonsultasi dengan dokter atau staf resepsionis kami untuk perpanjangan paket berikutnya.\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 13:08:09'),(65,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-6 dari 6*\n• Sisa Kuota Sesi: *0 Sesi Tersedia*\n\n🌟 *Selamat!* Seluruh 6 sesi paket terapi Anda telah tuntas terlaksana. Semoga hasil terapi memberikan kesembuhan dan kebugaran maksimal untuk Anda.\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-6 dari 6*\\n\\u2022 Sisa Kuota Sesi: *0 Sesi Tersedia*\\n\\n\\ud83c\\udf1f *Selamat!* Seluruh 6 sesi paket terapi Anda telah tuntas terlaksana. Semoga hasil terapi memberikan kesembuhan dan kebugaran maksimal untuk Anda.\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 13:08:09'),(66,1,'6281234567802','outbound','text','🎉 *PEMBELIAN PAKET TERAPI BERHASIL*\n\nHalo *Siti Nurhaliza*,\nTerima kasih telah mempercayakan perawatan kesehatan Anda kepada *Klinik Akupunktur Sehat Holistik*.\n\n📋 *Detail Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Total Kuota: *6 Sesi Tindakan*\n• Sisa Kuota: *6 Sesi*\n• Masa Berlaku s/d: *13/03/2027*\n\nSetiap kali Anda berkunjung dan melakukan terapi, kuota akan terpotong secara otomatis tanpa perlu pembayaran harian.\n\n_Klinik Dr. Lenny Tandya • Spesialis Akupunktur Medik & Pengobatan Komplementer_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83c\\udf89 *PEMBELIAN PAKET TERAPI BERHASIL*\\n\\nHalo *Siti Nurhaliza*,\\nTerima kasih telah mempercayakan perawatan kesehatan Anda kepada *Klinik Akupunktur Sehat Holistik*.\\n\\n\\ud83d\\udccb *Detail Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Total Kuota: *6 Sesi Tindakan*\\n\\u2022 Sisa Kuota: *6 Sesi*\\n\\u2022 Masa Berlaku s\\/d: *13\\/03\\/2027*\\n\\nSetiap kali Anda berkunjung dan melakukan terapi, kuota akan terpotong secara otomatis tanpa perlu pembayaran harian.\\n\\n_Klinik Dr. Lenny Tandya \\u2022 Spesialis Akupunktur Medik & Pengobatan Komplementer_\"}}','2026-11-13 15:13:57'),(67,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-1 dari 6*\n• Sisa Kuota Sesi: *5 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-1 dari 6*\\n\\u2022 Sisa Kuota Sesi: *5 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 15:13:57'),(68,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-2 dari 6*\n• Sisa Kuota Sesi: *4 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-2 dari 6*\\n\\u2022 Sisa Kuota Sesi: *4 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 15:13:57'),(69,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-3 dari 6*\n• Sisa Kuota Sesi: *3 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-3 dari 6*\\n\\u2022 Sisa Kuota Sesi: *3 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 15:13:57'),(70,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-4 dari 6*\n• Sisa Kuota Sesi: *2 Sesi Tersedia*\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-4 dari 6*\\n\\u2022 Sisa Kuota Sesi: *2 Sesi Tersedia*\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 15:13:57'),(71,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-5 dari 6*\n• Sisa Kuota Sesi: *1 Sesi Tersedia*\n\n⚠️ *Pengingat:* Kuota paket Anda tersisa *1 sesi lagi*. Anda dapat berkonsultasi dengan dokter atau staf resepsionis kami untuk perpanjangan paket berikutnya.\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-5 dari 6*\\n\\u2022 Sisa Kuota Sesi: *1 Sesi Tersedia*\\n\\n\\u26a0\\ufe0f *Pengingat:* Kuota paket Anda tersisa *1 sesi lagi*. Anda dapat berkonsultasi dengan dokter atau staf resepsionis kami untuk perpanjangan paket berikutnya.\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 15:13:57'),(72,1,'6281234567802','outbound','text','✅ *SESI TERAPI SELESAI*\n\nHalo *Siti Nurhaliza*,\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\n\n📊 *Status Kuota Paket Anda:*\n• Paket: *Paket Uji Coba 6 Sesi (Updated)*\n• Sesi Digunakan: *Sesi ke-6 dari 6*\n• Sisa Kuota Sesi: *0 Sesi Tersedia*\n\n🌟 *Selamat!* Seluruh 6 sesi paket terapi Anda telah tuntas terlaksana. Semoga hasil terapi memberikan kesembuhan dan kebugaran maksimal untuk Anda.\n\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! 🌿\n\n_Klinik Akupunktur Sehat Holistik_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6281234567802\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *SESI TERAPI SELESAI*\\n\\nHalo *Siti Nurhaliza*,\\nSesi tindakan terapi akupunktur Anda hari ini telah selesai dicatat.\\n\\n\\ud83d\\udcca *Status Kuota Paket Anda:*\\n\\u2022 Paket: *Paket Uji Coba 6 Sesi (Updated)*\\n\\u2022 Sesi Digunakan: *Sesi ke-6 dari 6*\\n\\u2022 Sisa Kuota Sesi: *0 Sesi Tersedia*\\n\\n\\ud83c\\udf1f *Selamat!* Seluruh 6 sesi paket terapi Anda telah tuntas terlaksana. Semoga hasil terapi memberikan kesembuhan dan kebugaran maksimal untuk Anda.\\n\\nTerima kasih atas kerja samanya. Sampai jumpa di jadwal terapi berikutnya! \\ud83c\\udf3f\\n\\n_Klinik Akupunktur Sehat Holistik_\"}}','2026-11-13 15:13:57'),(73,NULL,'6285825110090','inbound','text','tes','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"tes\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"tes\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794581087,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-13 21:44:47'),(74,NULL,'6285825110090','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Selamat datang di *Klinik Akupunktur Sehat Holistik*!\\n\\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\\nTerapis: *dr. Lenny Tandya, Sp.Ak*\\n\\nSilakan pilih menu berikut:\\n1\\ufe0f\\u20e3 *Daftar antrean*\\n2\\ufe0f\\u20e3 *Cek jadwal tersedia*\\n3\\ufe0f\\u20e3 *Cek status antrean*\\n4\\ufe0f\\u20e3 *Pembatalan jadwal*\\n5\\ufe0f\\u20e3 *Informasi layanan*\\n6\\ufe0f\\u20e3 *Hubungi petugas*\\n\\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._\"}}','2026-11-13 21:44:47'),(75,NULL,'6285825110090','inbound','text','tes','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"tes\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"tes\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794581212,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-13 21:46:52'),(76,NULL,'6285825110090','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','sent','192879589','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[192879589],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":941,\"remaining\":940,\"used\":1}},\"requestid\":1100464536,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-13 21:46:53'),(77,NULL,'6285825110090','outbound','text','Halo, ini adalah pesan uji coba dari Sistem Antrean Klinik Akupunktur Sehat Holistik.','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"unknown token\",\"status\":false},\"error\":\"\"}','2026-11-14 17:23:29'),(78,NULL,'6285825110090','outbound','text','Halo, ini adalah pesan uji coba dari Sistem Antrean Klinik Akupunktur Sehat Holistik.','sent','193030598','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[193030598],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":990,\"remaining\":989,\"used\":1}},\"requestid\":1102464328,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-14 17:23:54'),(79,NULL,'6285825110090','inbound','text','tes','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"tes\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"tes\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794651846,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:24:05'),(80,NULL,'6285825110090','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','sent','193030616','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[193030616],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":989,\"remaining\":988,\"used\":1}},\"requestid\":1102464781,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-14 17:24:06'),(81,NULL,'6285825110090','inbound','text','1','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"1\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"1\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794651852,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:24:12'),(82,NULL,'6285825110090','outbound','text','📋 *LANGKAH 1/3: PENDAFTARAN PASIEN / MEMBER BARU*\n\nHalo Kak *Aveline*!\nNomor WhatsApp Anda (*085825110090*) belum tercatat di data pasien klinik kami.\n\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\nContoh: `Budi Santoso`\n\n_(Jadwal terapis yang tersedia akan langsung ditampilkan setelah Anda mengisi nama)_\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_','sent','193030625','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[193030625],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":988,\"remaining\":987,\"used\":1}},\"requestid\":1102465000,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-14 17:24:12'),(83,NULL,'6285825110090','inbound','text','Aveline Ong','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"Aveline Ong\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"Aveline Ong\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794651862,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:24:22'),(84,NULL,'6285825110090','outbound','text','👋 Halo Kak *Aveline Ong*!\nData pendaftaran member Anda berhasil disimpan (*085825110090*).\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   17. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Kamis, 19 November 2026* — dr. Lenny Tandya, Sp.Ak\n   18. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   19. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   20. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   21. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   22. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   23. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 23*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102465301,\"status\":false},\"error\":\"\"}','2026-11-14 17:24:23'),(85,NULL,'6285825110090','inbound','text','tes','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"tes\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"tes\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653191,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:46:30'),(86,NULL,'6285825110090','outbound','text','⚠️ Pilihan jadwal tidak ditemukan. Silakan ketik angka *1 - 23* sesuai daftar slot di atas (atau contoh: `Besok 09:00`):','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102502365,\"status\":false},\"error\":\"\"}','2026-11-14 17:46:31'),(87,NULL,'6285825110090','inbound','text','halo','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"halo\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"halo\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653195,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:46:35'),(88,NULL,'6285825110090','outbound','text','⚠️ Pilihan jadwal tidak ditemukan. Silakan ketik angka *1 - 23* sesuai daftar slot di atas (atau contoh: `Besok 09:00`):','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102502411,\"status\":false},\"error\":\"\"}','2026-11-14 17:46:35'),(89,NULL,'6285825110090','outbound','text','Halo, ini adalah pesan uji coba dari Sistem Antrean Klinik Akupunktur Sehat Holistik.','sent','193033760','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[193033760],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":983,\"remaining\":982,\"used\":1}},\"requestid\":1102502767,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-14 17:47:05'),(90,NULL,'6285825110090','inbound','text','jadwal','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"jadwal\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"jadwal\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653235,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:47:15'),(91,NULL,'6285825110090','outbound','text','⚠️ Pilihan jadwal tidak ditemukan. Silakan ketik angka *1 - 23* sesuai daftar slot di atas (atau contoh: `Besok 09:00`):','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102502905,\"status\":false},\"error\":\"\"}','2026-11-14 17:47:15'),(92,NULL,'6285825110090','inbound','text','halo','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"halo\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"halo\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653253,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:47:32'),(93,NULL,'6285825110090','outbound','text','⚠️ Pilihan jadwal tidak ditemukan. Silakan ketik angka *1 - 23* sesuai daftar slot di atas (atau contoh: `Besok 09:00`):','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102503137,\"status\":false},\"error\":\"\"}','2026-11-14 17:47:32'),(94,NULL,'6285825110090','outbound','text','Halo, ini adalah pesan uji coba dari Sistem Antrean Klinik Akupunktur Sehat Holistik.','sent','193033844','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[193033844],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":982,\"remaining\":981,\"used\":1}},\"requestid\":1102503885,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-14 17:47:56'),(95,NULL,'6285825110090','inbound','text','tes','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"tes\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"tes\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653284,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:48:03'),(96,NULL,'6285825110090','outbound','text','⚠️ Pilihan jadwal tidak ditemukan. Silakan ketik angka *1 - 23* sesuai daftar slot di atas (atau contoh: `Besok 09:00`):','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102504234,\"status\":false},\"error\":\"\"}','2026-11-14 17:48:04'),(97,NULL,'6285825110090','inbound','text','0','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"0\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"0\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653337,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:48:56'),(98,NULL,'6285825110090','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','sent','193033930','{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"detail\":\"success! message in queue\",\"id\":[193033930],\"process\":\"pending\",\"quota\":{\"6281803881011\":{\"details\":\"deduced from total quota\",\"quota\":981,\"remaining\":980,\"used\":1}},\"requestid\":1102506006,\"status\":true,\"target\":[\"6285825110090\"]},\"error\":\"\"}','2026-11-14 17:48:57'),(99,NULL,'6285825110090','inbound','text','1','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"1\",\"mode\":\"lid\",\"name\":\"Aveline\",\"pengirim\":\"6285825110090\",\"pesan\":\"1\",\"pollname\":\"\",\"pushname\":\"Aveline\",\"quick\":false,\"sender\":\"6285825110090\",\"senderlid\":\"44345621258287@lid\",\"text\":\"non-button message\",\"timestamp\":1794653348,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:49:08'),(100,NULL,'6285825110090','outbound','text','👋 Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\nData member Anda telah ditemukan (*085825110090*).\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama/nomor)_\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   17. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Kamis, 19 November 2026* — dr. Lenny Tandya, Sp.Ak\n   18. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   19. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   20. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   21. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   22. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   23. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 23*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','failed',NULL,'{\"provider\":\"fonnte\",\"http_code\":200,\"response\":{\"reason\":\"invalid message request on free package\",\"requestid\":1102506323,\"status\":false},\"error\":\"\"}','2026-11-14 17:49:08'),(101,10,'628982123264','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628982123264\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Selamat datang di *Klinik Akupunktur Sehat Holistik*!\\n\\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\\nTerapis: *dr. Lenny Tandya, Sp.Ak*\\n\\nSilakan pilih menu berikut:\\n1\\ufe0f\\u20e3 *Daftar antrean*\\n2\\ufe0f\\u20e3 *Cek jadwal tersedia*\\n3\\ufe0f\\u20e3 *Cek status antrean*\\n4\\ufe0f\\u20e3 *Pembatalan jadwal*\\n5\\ufe0f\\u20e3 *Informasi layanan*\\n6\\ufe0f\\u20e3 *Hubungi petugas*\\n\\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._\"}}','2026-11-14 17:53:35'),(102,10,'628982123264','outbound','text','📋 *LANGKAH 1/3: PENDAFTARAN PASIEN / MEMBER BARU*\n\nSelamat datang di Layanan Pendaftaran *Klinik Akupunktur Sehat Holistik*.\nNomor WhatsApp Anda (*08982123264*) belum tercatat di data pasien klinik kami.\n\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\nContoh: `Budi Santoso`\n\n_(Jadwal terapis yang tersedia akan langsung ditampilkan setelah Anda mengisi nama)_\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628982123264\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: PENDAFTARAN PASIEN \\/ MEMBER BARU*\\n\\nSelamat datang di Layanan Pendaftaran *Klinik Akupunktur Sehat Holistik*.\\nNomor WhatsApp Anda (*08982123264*) belum tercatat di data pasien klinik kami.\\n\\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\\nContoh: `Budi Santoso`\\n\\n_(Jadwal terapis yang tersedia akan langsung ditampilkan setelah Anda mengisi nama)_\\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_\"}}','2026-11-14 17:53:35'),(103,10,'628982123264','outbound','text','👋 Halo Kak *Dewi Sartika*!\nData pendaftaran member Anda berhasil disimpan (*08982123264*).\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   17. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Kamis, 19 November 2026* — dr. Lenny Tandya, Sp.Ak\n   18. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   19. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   20. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   21. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   22. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   23. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 23*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628982123264\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Dewi Sartika*!\\nData pendaftaran member Anda berhasil disimpan (*08982123264*).\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   17. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Kamis, 19 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   18. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   19. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   20. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   21. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   22. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   23. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 23*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 17:53:35'),(104,10,'628982123264','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Dewi Sartika\n• *No. Telepon:* 08982123264\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628982123264\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Dewi Sartika\\n\\u2022 *No. Telepon:* 08982123264\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 17:53:35'),(105,10,'628982123264','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-09\n🏷️ *Kode Booking:* KJ-011\n👤 *Nama:* Dewi Sartika\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628982123264\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-09\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-011\\n\\ud83d\\udc64 *Nama:* Dewi Sartika\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 17:53:35'),(106,NULL,'6285825110090','outbound','text','Test benchmark','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Test benchmark\"}}','2026-11-14 17:54:01'),(107,11,'628989370972','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628989370972\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Selamat datang di *Klinik Akupunktur Sehat Holistik*!\\n\\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\\nTerapis: *dr. Lenny Tandya, Sp.Ak*\\n\\nSilakan pilih menu berikut:\\n1\\ufe0f\\u20e3 *Daftar antrean*\\n2\\ufe0f\\u20e3 *Cek jadwal tersedia*\\n3\\ufe0f\\u20e3 *Cek status antrean*\\n4\\ufe0f\\u20e3 *Pembatalan jadwal*\\n5\\ufe0f\\u20e3 *Informasi layanan*\\n6\\ufe0f\\u20e3 *Hubungi petugas*\\n\\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._\"}}','2026-11-14 17:55:08'),(108,11,'628989370972','outbound','text','📋 *LANGKAH 1/3: PENDAFTARAN PASIEN / MEMBER BARU*\n\nSelamat datang di Layanan Pendaftaran *Klinik Akupunktur Sehat Holistik*.\nNomor WhatsApp Anda (*08989370972*) belum tercatat di data pasien klinik kami.\n\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\nContoh: `Budi Santoso`\n\n_(Jadwal terapis yang tersedia akan langsung ditampilkan setelah Anda mengisi nama)_\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628989370972\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: PENDAFTARAN PASIEN \\/ MEMBER BARU*\\n\\nSelamat datang di Layanan Pendaftaran *Klinik Akupunktur Sehat Holistik*.\\nNomor WhatsApp Anda (*08989370972*) belum tercatat di data pasien klinik kami.\\n\\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\\nContoh: `Budi Santoso`\\n\\n_(Jadwal terapis yang tersedia akan langsung ditampilkan setelah Anda mengisi nama)_\\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_\"}}','2026-11-14 17:55:08'),(109,11,'628989370972','outbound','text','👋 Halo Kak *Dewi Sartika*!\nData pendaftaran member Anda berhasil disimpan (*08989370972*).\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 7 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   17. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Kamis, 19 November 2026* — dr. Lenny Tandya, Sp.Ak\n   18. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   19. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   20. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   21. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   22. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   23. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 23*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628989370972\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Dewi Sartika*!\\nData pendaftaran member Anda berhasil disimpan (*08989370972*).\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 7 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   17. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Kamis, 19 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   18. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   19. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   20. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   21. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   22. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   23. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 23*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 17:55:08'),(110,11,'628989370972','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Dewi Sartika\n• *No. Telepon:* 08989370972\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628989370972\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Dewi Sartika\\n\\u2022 *No. Telepon:* 08989370972\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 17:55:08'),(111,11,'628989370972','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-10\n🏷️ *Kode Booking:* KJ-012\n👤 *Nama:* Dewi Sartika\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628989370972\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-10\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-012\\n\\ud83d\\udc64 *Nama:* Dewi Sartika\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 17:55:08'),(112,12,'628813120122','inbound','text','non-text message','received','0','{\"choices\":[],\"device\":\"6281803881011\",\"extension\":\"\",\"filename\":\"\",\"inboxid\":0,\"isforwarded\":false,\"isgroup\":false,\"location\":\"\",\"message\":\"non-text message\",\"mode\":\"lid\",\"name\":\"ongkie\",\"pengirim\":\"628813120122\",\"pesan\":\"non-text message\",\"pollname\":\"\",\"pushname\":\"ongkie\",\"quick\":false,\"sender\":\"628813120122\",\"senderlid\":\"130343701102748@lid\",\"text\":\"non-button message\",\"timestamp\":1794653724,\"type\":\"text\",\"url\":\"\",\"username\":\"6281803881011\"}','2026-11-14 17:55:24'),(113,12,'628813120122','outbound','text','⚠️ Pilihan tidak valid. Silakan balas dengan angka 1 sampai 6.\n\nSelamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628813120122\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u26a0\\ufe0f Pilihan tidak valid. Silakan balas dengan angka 1 sampai 6.\\n\\nSelamat datang di *Klinik Akupunktur Sehat Holistik*!\\n\\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\\nTerapis: *dr. Lenny Tandya, Sp.Ak*\\n\\nSilakan pilih menu berikut:\\n1\\ufe0f\\u20e3 *Daftar antrean*\\n2\\ufe0f\\u20e3 *Cek jadwal tersedia*\\n3\\ufe0f\\u20e3 *Cek status antrean*\\n4\\ufe0f\\u20e3 *Pembatalan jadwal*\\n5\\ufe0f\\u20e3 *Informasi layanan*\\n6\\ufe0f\\u20e3 *Hubungi petugas*\\n\\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._\"}}','2026-11-14 17:55:24'),(114,13,'628955744063','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Selamat datang di *Klinik Akupunktur Sehat Holistik*!\\n\\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\\nTerapis: *dr. Lenny Tandya, Sp.Ak*\\n\\nSilakan pilih menu berikut:\\n1\\ufe0f\\u20e3 *Daftar antrean*\\n2\\ufe0f\\u20e3 *Cek jadwal tersedia*\\n3\\ufe0f\\u20e3 *Cek status antrean*\\n4\\ufe0f\\u20e3 *Pembatalan jadwal*\\n5\\ufe0f\\u20e3 *Informasi layanan*\\n6\\ufe0f\\u20e3 *Hubungi petugas*\\n\\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._\"}}','2026-11-14 18:04:52'),(115,13,'628955744063','outbound','text','📋 *LANGKAH 1/3: PENDAFTARAN PASIEN / MEMBER BARU*\n\nSelamat datang di Layanan Pendaftaran *Klinik Akupunktur Sehat Holistik*.\nNomor WhatsApp Anda (*08955744063*) belum tercatat di data pasien klinik kami.\n\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\nContoh: `Budi Santoso`\n\n_(Jadwal terapis yang tersedia akan langsung ditampilkan pada Langkah 2 setelah Anda mengisi nama)_\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_\n\n_(Ketik 0 untuk kembali ke Menu Utama)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: PENDAFTARAN PASIEN \\/ MEMBER BARU*\\n\\nSelamat datang di Layanan Pendaftaran *Klinik Akupunktur Sehat Holistik*.\\nNomor WhatsApp Anda (*08955744063*) belum tercatat di data pasien klinik kami.\\n\\nSilakan ketik *Nama Lengkap Pasien* terlebih dahulu:\\nContoh: `Budi Santoso`\\n\\n_(Jadwal terapis yang tersedia akan langsung ditampilkan pada Langkah 2 setelah Anda mengisi nama)_\\n_(Atau ketik: `Nama, No HP` jika mendaftarkan nomor telepon lain)_\\n\\n_(Ketik 0 untuk kembali ke Menu Utama)_\"}}','2026-11-14 18:04:52'),(116,13,'628955744063','outbound','text','👋 Halo Kak *Siti Rahma*!\nData pendaftaran member Anda berhasil disimpan (*08955744063*).\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 6 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Siti Rahma*!\\nData pendaftaran member Anda berhasil disimpan (*08955744063*).\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 6 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 18:04:52'),(117,13,'628955744063','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Siti Rahma\n• *No. Telepon:* 08955744063\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Siti Rahma\\n\\u2022 *No. Telepon:* 08955744063\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 18:04:52'),(118,13,'628955744063','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-11\n🏷️ *Kode Booking:* KJ-013\n👤 *Nama:* Siti Rahma\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-11\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-013\\n\\ud83d\\udc64 *Nama:* Siti Rahma\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 18:04:52'),(119,13,'628955744063','outbound','text','Selamat datang di *Klinik Akupunktur Sehat Holistik*!\n\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\nTerapis: *dr. Lenny Tandya, Sp.Ak*\n\nSilakan pilih menu berikut:\n1️⃣ *Daftar antrean*\n2️⃣ *Cek jadwal tersedia*\n3️⃣ *Cek status antrean*\n4️⃣ *Pembatalan jadwal*\n5️⃣ *Informasi layanan*\n6️⃣ *Hubungi petugas*\n\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"Selamat datang di *Klinik Akupunktur Sehat Holistik*!\\n\\nKami siap membantu Anda melakukan pendaftaran dan mendapatkan informasi layanan klinik.\\nTerapis: *dr. Lenny Tandya, Sp.Ak*\\n\\nSilakan pilih menu berikut:\\n1\\ufe0f\\u20e3 *Daftar antrean*\\n2\\ufe0f\\u20e3 *Cek jadwal tersedia*\\n3\\ufe0f\\u20e3 *Cek status antrean*\\n4\\ufe0f\\u20e3 *Pembatalan jadwal*\\n5\\ufe0f\\u20e3 *Informasi layanan*\\n6\\ufe0f\\u20e3 *Hubungi petugas*\\n\\n_Ketik angka pilihan Anda (1 - 6) atau ketik 0 untuk bantuan._\"}}','2026-11-14 18:04:52'),(120,13,'628955744063','outbound','text','📋 *LANGKAH 1/3: DATA PASIEN / MEMBER*\n\nHalo Kak *Siti Rahma*!\nNomor WhatsApp Anda telah terdata di klinik kami (*08955744063*).\n\nSilakan pilih / ketik nama pasien yang akan berobat:\n• Ketik *1* untuk mendaftar atas nama sendiri (*Siti Rahma*)\n• Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga / kerabat\n\n_(Ketik 0 untuk batal / kembali ke Menu Utama)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: DATA PASIEN \\/ MEMBER*\\n\\nHalo Kak *Siti Rahma*!\\nNomor WhatsApp Anda telah terdata di klinik kami (*08955744063*).\\n\\nSilakan pilih \\/ ketik nama pasien yang akan berobat:\\n\\u2022 Ketik *1* untuk mendaftar atas nama sendiri (*Siti Rahma*)\\n\\u2022 Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga \\/ kerabat\\n\\n_(Ketik 0 untuk batal \\/ kembali ke Menu Utama)_\"}}','2026-11-14 18:04:52'),(121,13,'628955744063','outbound','text','👋 Halo Kak *Siti Rahma*! Senang bertemu kembali dengan Anda.\nData member Anda telah ditemukan (*08955744063*).\n_(Bukan Kak Siti Rahma? Ketik *GANTI* untuk ganti nama/nomor)_\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 5 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Siti Rahma*! Senang bertemu kembali dengan Anda.\\nData member Anda telah ditemukan (*08955744063*).\\n_(Bukan Kak Siti Rahma? Ketik *GANTI* untuk ganti nama\\/nomor)_\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 5 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 18:04:52'),(122,13,'628955744063','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Siti Rahma\n• *No. Telepon:* 08955744063\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Siti Rahma\\n\\u2022 *No. Telepon:* 08955744063\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 18:04:52'),(123,13,'628955744063','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-12\n🏷️ *Kode Booking:* KJ-014\n👤 *Nama:* Siti Rahma\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"628955744063\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-12\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-014\\n\\ud83d\\udc64 *Nama:* Siti Rahma\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 18:04:52'),(124,NULL,'6285825110090','outbound','text','📋 *LANGKAH 1/3: DATA PASIEN / MEMBER*\n\nHalo Kak *Aveline Ong*!\nNomor WhatsApp Anda telah terdata di klinik kami (*085825110090*).\n\nSilakan pilih / ketik nama pasien yang akan berobat:\n• Ketik *1* untuk mendaftar atas nama sendiri (*Aveline Ong*)\n• Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga / kerabat\n\n_(Ketik 0 untuk batal / kembali ke Menu Utama)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: DATA PASIEN \\/ MEMBER*\\n\\nHalo Kak *Aveline Ong*!\\nNomor WhatsApp Anda telah terdata di klinik kami (*085825110090*).\\n\\nSilakan pilih \\/ ketik nama pasien yang akan berobat:\\n\\u2022 Ketik *1* untuk mendaftar atas nama sendiri (*Aveline Ong*)\\n\\u2022 Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga \\/ kerabat\\n\\n_(Ketik 0 untuk batal \\/ kembali ke Menu Utama)_\"}}','2026-11-14 21:59:07'),(125,NULL,'6285825110090','outbound','text','👋 Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\nData member Anda telah ditemukan (*085825110090*).\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama/nomor)_\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 4 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\\nData member Anda telah ditemukan (*085825110090*).\\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama\\/nomor)_\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 4 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 21:59:07'),(126,NULL,'6285825110090','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Aveline Ong\n• *No. Telepon:* 085825110090\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Aveline Ong\\n\\u2022 *No. Telepon:* 085825110090\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 21:59:07'),(127,NULL,'6285825110090','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-13\n🏷️ *Kode Booking:* KJ-015\n👤 *Nama:* Aveline Ong\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-13\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-015\\n\\ud83d\\udc64 *Nama:* Aveline Ong\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 21:59:07'),(128,NULL,'6285825110090','outbound','text','📋 *LANGKAH 1/3: DATA PASIEN / MEMBER*\n\nHalo Kak *Aveline Ong*!\nNomor WhatsApp Anda telah terdata di klinik kami (*085825110090*).\n\nSilakan pilih / ketik nama pasien yang akan berobat:\n• Ketik *1* untuk mendaftar atas nama sendiri (*Aveline Ong*)\n• Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga / kerabat\n\n_(Ketik 0 untuk batal / kembali ke Menu Utama)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: DATA PASIEN \\/ MEMBER*\\n\\nHalo Kak *Aveline Ong*!\\nNomor WhatsApp Anda telah terdata di klinik kami (*085825110090*).\\n\\nSilakan pilih \\/ ketik nama pasien yang akan berobat:\\n\\u2022 Ketik *1* untuk mendaftar atas nama sendiri (*Aveline Ong*)\\n\\u2022 Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga \\/ kerabat\\n\\n_(Ketik 0 untuk batal \\/ kembali ke Menu Utama)_\"}}','2026-11-14 22:05:09'),(129,NULL,'6285825110090','outbound','text','👋 Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\nData member Anda telah ditemukan (*085825110090*).\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama/nomor)_\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 3 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\\nData member Anda telah ditemukan (*085825110090*).\\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama\\/nomor)_\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 3 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 22:05:09'),(130,NULL,'6285825110090','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Aveline Ong\n• *No. Telepon:* 085825110090\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Aveline Ong\\n\\u2022 *No. Telepon:* 085825110090\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 22:05:09'),(131,NULL,'6285825110090','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-14\n🏷️ *Kode Booking:* KJ-016\n👤 *Nama:* Aveline Ong\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-14\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-016\\n\\ud83d\\udc64 *Nama:* Aveline Ong\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 22:05:09'),(132,16,'6285825110090','outbound','text','📋 *LANGKAH 1/3: DATA PASIEN / MEMBER*\n\nHalo Kak *Aveline Ong*!\nNomor WhatsApp Anda telah terdata di klinik kami (*085825110090*).\n\nSilakan pilih / ketik nama pasien yang akan berobat:\n• Ketik *1* untuk mendaftar atas nama sendiri (*Aveline Ong*)\n• Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga / kerabat\n\n_(Ketik 0 untuk batal / kembali ke Menu Utama)_','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 1\\/3: DATA PASIEN \\/ MEMBER*\\n\\nHalo Kak *Aveline Ong*!\\nNomor WhatsApp Anda telah terdata di klinik kami (*085825110090*).\\n\\nSilakan pilih \\/ ketik nama pasien yang akan berobat:\\n\\u2022 Ketik *1* untuk mendaftar atas nama sendiri (*Aveline Ong*)\\n\\u2022 Atau ketik *Nama Lengkap Pasien* jika mendaftarkan keluarga \\/ kerabat\\n\\n_(Ketik 0 untuk batal \\/ kembali ke Menu Utama)_\"}}','2026-11-14 22:31:28'),(133,16,'6285825110090','outbound','text','👋 Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\nData member Anda telah ditemukan (*085825110090*).\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama/nomor)_\n\n📅 *LANGKAH 2/3: PILIH HARI & JAM YANG TERSEDIA*\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\n📌 *Senin, 16 November 2026* — dr. Lenny Tandya, Sp.Ak\n   1. *08:00 - 09:00 WIB* _(Sisa 2 slot)_\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Selasa, 17 November 2026* — dr. Lenny Tandya, Sp.Ak\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\n\n📌 *Rabu, 18 November 2026* — dr. Lenny Tandya, Sp.Ak\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\n\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udc4b Halo Kak *Aveline Ong*! Senang bertemu kembali dengan Anda.\\nData member Anda telah ditemukan (*085825110090*).\\n_(Bukan Kak Aveline Ong? Ketik *GANTI* untuk ganti nama\\/nomor)_\\n\\n\\ud83d\\udcc5 *LANGKAH 2\\/3: PILIH HARI & JAM YANG TERSEDIA*\\nSilakan langsung pilih nomor jadwal hari & jam yang masih kosong berikut:\\n\\ud83d\\udccc *Senin, 16 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   1. *08:00 - 09:00 WIB* _(Sisa 2 slot)_\\n   2. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   3. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   4. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   5. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Selasa, 17 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   6. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   7. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   8. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   9. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   10. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n   11. *16:00 - 17:00 WIB* _(Sisa 8 slot)_\\n\\n\\ud83d\\udccc *Rabu, 18 November 2026* \\u2014 dr. Lenny Tandya, Sp.Ak\\n   12. *08:00 - 09:00 WIB* _(Sisa 8 slot)_\\n   13. *09:00 - 10:00 WIB* _(Sisa 8 slot)_\\n   14. *10:00 - 11:00 WIB* _(Sisa 8 slot)_\\n   15. *11:00 - 12:00 WIB* _(Sisa 8 slot)_\\n   16. *13:00 - 14:00 WIB* _(Sisa 8 slot)_\\n\\n_Ketik nomor pilihan slot (*1 - 16*), atau ketik hari & jam (contoh: Besok 09:00). Ketik 0 untuk batal._\"}}','2026-11-14 22:31:28'),(134,16,'6285825110090','outbound','text','📋 *LANGKAH 3/3: KONFIRMASI PENDAFTARAN*\n\nMohon periksa kembali data pendaftaran Anda:\n\n• *Nama Member:* Aveline Ong\n• *No. Telepon:* 085825110090\n• *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak\n• *Tanggal:* Senin, 16 November 2026\n• *Jam Pelayanan:* 08:00 - 09:00 WIB\n• *Sumber:* WhatsApp\n\nApakah data sudah sesuai?\nKetik *YA* atau *1* untuk MENYIMPAN booking.\nKetik *BATAL* atau *0* untuk membatalkan.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\ud83d\\udccb *LANGKAH 3\\/3: KONFIRMASI PENDAFTARAN*\\n\\nMohon periksa kembali data pendaftaran Anda:\\n\\n\\u2022 *Nama Member:* Aveline Ong\\n\\u2022 *No. Telepon:* 085825110090\\n\\u2022 *Dokter \\/ Terapis:* dr. Lenny Tandya, Sp.Ak\\n\\u2022 *Tanggal:* Senin, 16 November 2026\\n\\u2022 *Jam Pelayanan:* 08:00 - 09:00 WIB\\n\\u2022 *Sumber:* WhatsApp\\n\\nApakah data sudah sesuai?\\nKetik *YA* atau *1* untuk MENYIMPAN booking.\\nKetik *BATAL* atau *0* untuk membatalkan.\"}}','2026-11-14 22:31:28'),(135,16,'6285825110090','outbound','text','✅ *Pendaftaran Anda berhasil!*\n\n📋 *No. Antrean:* A-15\n🏷️ *Kode Booking:* KJ-017\n👤 *Nama:* Aveline Ong\n📅 *Tanggal:* Senin, 16 November 2026\n⏰ *Jam:* 08:00 - 09:00 WIB\n\n⚠️ *Petunjuk Sebelum Tindakan:*\n1. Jangan datang dengan perut kosong.\n2. Kenakan pakaian longgar.\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\n\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.','simulated',NULL,'{\"messaging_product\":\"whatsapp\",\"recipient_type\":\"individual\",\"to\":\"6285825110090\",\"type\":\"text\",\"text\":{\"preview_url\":false,\"body\":\"\\u2705 *Pendaftaran Anda berhasil!*\\n\\n\\ud83d\\udccb *No. Antrean:* A-15\\n\\ud83c\\udff7\\ufe0f *Kode Booking:* KJ-017\\n\\ud83d\\udc64 *Nama:* Aveline Ong\\n\\ud83d\\udcc5 *Tanggal:* Senin, 16 November 2026\\n\\u23f0 *Jam:* 08:00 - 09:00 WIB\\n\\n\\u26a0\\ufe0f *Petunjuk Sebelum Tindakan:*\\n1. Jangan datang dengan perut kosong.\\n2. Kenakan pakaian longgar.\\n3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.\\n\\nTerima kasih telah menggunakan layanan *Klinik Akupunktur Sehat Holistik*. Ketik *0* kapan saja untuk kembali ke Menu.\"}}','2026-11-14 22:31:28');
/*!40000 ALTER TABLE `whatsapp_messages` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-15 10:48:38
