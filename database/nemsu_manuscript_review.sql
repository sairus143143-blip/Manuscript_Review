-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: nemsu_manuscript_review
-- ------------------------------------------------------
-- Server version	8.0.30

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
-- Current Database: `nemsu_manuscript_review`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `nemsu_manuscript_review` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `nemsu_manuscript_review`;

--
-- Table structure for table `adviser_instructions`
--

DROP TABLE IF EXISTS `adviser_instructions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `adviser_instructions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manuscript_id` bigint unsigned NOT NULL,
  `author_id` bigint unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` varchar(3000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_at` date DEFAULT NULL,
  `student_response` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('open','addressed','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `addressed_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `adviser_instructions_manuscript_id_index` (`manuscript_id`),
  KEY `adviser_instructions_author_id_foreign` (`author_id`),
  CONSTRAINT `adviser_instructions_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `adviser_instructions_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `adviser_instructions`
--

LOCK TABLES `adviser_instructions` WRITE;
/*!40000 ALTER TABLE `adviser_instructions` DISABLE KEYS */;
/*!40000 ALTER TABLE `adviser_instructions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coordinator_validations`
--

DROP TABLE IF EXISTS `coordinator_validations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coordinator_validations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manuscript_id` bigint unsigned NOT NULL,
  `submitted_by` bigint unsigned NOT NULL,
  `coordinator_id` bigint unsigned DEFAULT NULL,
  `decision` enum('pending','approved','returned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` varchar(3000) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `coordinator_validations_manuscript_id_index` (`manuscript_id`),
  KEY `coordinator_validations_submitted_by_foreign` (`submitted_by`),
  KEY `coordinator_validations_coordinator_id_foreign` (`coordinator_id`),
  CONSTRAINT `coordinator_validations_coordinator_id_foreign` FOREIGN KEY (`coordinator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coordinator_validations_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coordinator_validations_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coordinator_validations`
--

LOCK TABLES `coordinator_validations` WRITE;
/*!40000 ALTER TABLE `coordinator_validations` DISABLE KEYS */;
INSERT INTO `coordinator_validations` VALUES (4,12,6,NULL,'pending','','2026-11-26 09:19:04','2026-11-29 05:32:23'),(6,12,6,NULL,'pending','','2026-11-29 12:28:56','2026-11-29 12:28:56');
/*!40000 ALTER TABLE `coordinator_validations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_events`
--

DROP TABLE IF EXISTS `login_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `logged_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `login_events_user_id_index` (`user_id`),
  KEY `login_events_logged_at_index` (`logged_at`),
  CONSTRAINT `login_events_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=145 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_events`
--

LOCK TABLES `login_events` WRITE;
/*!40000 ALTER TABLE `login_events` DISABLE KEYS */;
INSERT INTO `login_events` VALUES (20,6,'2026-11-26 08:51:17'),(21,12,'2026-11-26 08:52:34'),(22,6,'2026-11-26 08:52:56'),(23,12,'2026-11-26 08:54:11'),(43,6,'2026-11-26 09:14:53'),(44,25,'2026-11-26 09:16:14'),(45,26,'2026-11-26 09:17:26'),(46,6,'2026-11-26 09:18:10'),(47,12,'2026-11-26 09:19:23'),(48,6,'2026-11-27 01:44:11'),(49,1,'2026-11-27 01:45:40'),(50,1,'2026-11-27 02:39:10'),(52,1,'2026-11-27 02:39:10'),(54,1,'2026-11-27 02:39:16'),(55,1,'2026-11-27 02:40:18'),(56,6,'2026-11-27 02:43:10'),(57,6,'2026-11-27 02:47:20'),(58,1,'2026-11-27 15:09:33'),(59,12,'2026-11-27 15:10:46'),(60,26,'2026-11-27 15:27:40'),(61,25,'2026-11-27 15:27:41'),(62,25,'2026-11-27 15:35:18'),(63,26,'2026-11-27 15:35:59'),(64,6,'2026-11-27 15:36:53'),(65,6,'2026-11-29 05:28:04'),(66,12,'2026-11-29 05:28:04'),(67,25,'2026-11-29 05:28:04'),(68,26,'2026-11-29 05:28:04'),(69,12,'2026-11-29 05:30:07'),(70,6,'2026-11-29 05:30:09'),(71,12,'2026-11-29 05:30:11'),(72,25,'2026-11-29 05:30:14'),(73,26,'2026-11-29 05:30:16'),(74,25,'2026-11-29 05:35:01'),(75,12,'2026-11-29 05:36:45'),(76,25,'2026-11-29 05:36:45'),(77,26,'2026-11-29 05:36:46'),(78,12,'2026-11-29 06:09:57'),(79,6,'2026-11-29 06:11:19'),(80,6,'2026-11-29 10:12:57'),(81,1,'2026-11-29 10:23:24'),(82,6,'2026-11-29 10:23:25'),(83,1,'2026-11-29 10:23:57'),(84,26,'2026-11-29 10:29:12'),(85,6,'2026-11-29 11:33:28'),(86,6,'2026-11-29 11:48:53'),(87,6,'2026-11-29 11:49:44'),(88,12,'2026-11-29 12:09:20'),(89,6,'2026-11-29 12:09:45'),(90,6,'2026-11-29 12:16:26'),(91,6,'2026-11-29 12:23:58'),(92,6,'2026-11-29 12:24:29'),(93,6,'2026-11-29 12:28:35'),(94,6,'2026-11-29 13:17:18'),(95,6,'2026-11-29 14:01:29'),(96,6,'2026-11-29 14:24:28'),(97,12,'2026-11-29 14:59:00'),(98,6,'2026-11-29 14:59:27'),(99,12,'2026-11-29 15:00:10'),(100,6,'2026-11-29 15:01:49'),(101,12,'2026-11-29 16:09:52'),(102,6,'2026-11-29 16:10:26'),(103,1,'2026-11-29 16:11:53'),(104,6,'2026-11-29 16:12:35'),(105,1,'2026-11-29 16:13:05'),(106,1,'2026-11-29 16:13:24'),(107,6,'2026-11-29 16:22:40'),(108,6,'2026-11-29 16:25:47'),(109,6,'2026-11-29 16:33:17'),(110,6,'2026-11-30 05:16:49'),(111,6,'2026-11-30 08:27:43'),(112,6,'2026-11-30 09:45:16'),(113,6,'2026-11-30 09:59:07'),(114,6,'2026-11-30 10:05:30'),(115,6,'2026-11-30 10:39:52'),(116,6,'2026-11-30 10:44:43'),(117,6,'2026-11-30 10:48:46'),(118,6,'2026-11-30 10:51:31'),(119,6,'2026-11-30 10:53:24'),(120,6,'2026-11-30 10:54:07'),(121,6,'2026-11-30 10:56:03'),(122,12,'2026-11-30 13:00:21'),(123,6,'2026-11-30 13:07:50'),(124,6,'2026-11-30 13:11:01'),(125,6,'2026-11-30 13:12:31'),(126,6,'2026-11-30 13:13:25'),(127,6,'2026-11-30 13:14:19'),(128,6,'2026-11-30 13:15:08'),(129,6,'2026-11-30 14:22:16'),(130,6,'2026-11-30 14:52:52'),(131,6,'2026-11-30 14:58:52'),(132,6,'2026-12-01 05:27:22'),(133,6,'2026-12-01 08:14:36'),(134,6,'2026-12-01 08:15:10'),(135,1,'2026-12-01 08:18:17'),(136,1,'2026-12-01 09:45:18'),(137,37,'2026-12-01 09:45:52'),(138,6,'2026-12-01 09:49:02'),(139,12,'2026-12-01 09:51:28'),(140,1,'2026-12-01 10:00:26'),(141,6,'2026-12-07 13:55:25'),(142,1,'2026-12-07 14:46:14'),(143,1,'2026-12-07 15:27:22'),(144,45,'2026-12-07 16:57:22');
/*!40000 ALTER TABLE `login_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manuscript_collaborators`
--

DROP TABLE IF EXISTS `manuscript_collaborators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manuscript_collaborators` (
  `manuscript_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `invited_by` bigint unsigned NOT NULL,
  `permission` enum('editor','commenter') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'editor',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `revoked_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`manuscript_id`,`user_id`),
  KEY `manuscript_collaborators_user_id_index` (`user_id`),
  KEY `manuscript_collaborators_invited_by_foreign` (`invited_by`),
  CONSTRAINT `manuscript_collaborators_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_collaborators_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_collaborators_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manuscript_collaborators`
--

LOCK TABLES `manuscript_collaborators` WRITE;
/*!40000 ALTER TABLE `manuscript_collaborators` DISABLE KEYS */;
/*!40000 ALTER TABLE `manuscript_collaborators` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manuscript_comments`
--

DROP TABLE IF EXISTS `manuscript_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manuscript_comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manuscript_id` bigint unsigned NOT NULL,
  `author_id` bigint unsigned NOT NULL,
  `body` varchar(3000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `selection_start` int unsigned DEFAULT NULL,
  `selection_end` int unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `manuscript_comments_manuscript_id_index` (`manuscript_id`),
  KEY `manuscript_comments_author_id_foreign` (`author_id`),
  CONSTRAINT `manuscript_comments_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_comments_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manuscript_comments`
--

LOCK TABLES `manuscript_comments` WRITE;
/*!40000 ALTER TABLE `manuscript_comments` DISABLE KEYS */;
INSERT INTO `manuscript_comments` VALUES (5,4,12,'need to change this','accessible training, and consistent support for local organizations.',285,353,'2026-11-26 08:03:43'),(9,12,12,'revise','As part of the course requirement in GE-Rizal, the students are required to have their Talent Presentation in the form of either Speech Choir or Sabayang Pagbigkas, Spoken Poetry, Role- Play, and/or Singing. In line with this, the following rules and guidelines are provided:',58,333,'2026-11-29 12:09:31'),(12,6,6,'mali ini','O-Sei-San (Seiko Usui) (1888)\n\nA Japanese noblewoman who assisted Rizal in mastering Japanese language, calligraphy, and cultural customs during his 1888 stay in Tokyo.',1104,1272,'2026-12-01 08:16:02');
/*!40000 ALTER TABLE `manuscript_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manuscript_files`
--

DROP TABLE IF EXISTS `manuscript_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manuscript_files` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manuscript_id` bigint unsigned NOT NULL,
  `uploader_id` bigint unsigned NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `manuscript_files_stored_name_unique` (`stored_name`),
  KEY `manuscript_files_manuscript_id_index` (`manuscript_id`),
  KEY `manuscript_files_uploader_id_foreign` (`uploader_id`),
  CONSTRAINT `manuscript_files_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_files_uploader_id_foreign` FOREIGN KEY (`uploader_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manuscript_files`
--

LOCK TABLES `manuscript_files` WRITE;
/*!40000 ALTER TABLE `manuscript_files` DISABLE KEYS */;
INSERT INTO `manuscript_files` VALUES (2,6,6,'RIZAL-POINTERS.docx','a503d77dc982b23c91491b453d50cc7751965ac2f42c9aaa4270675597a956b4.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',1548224,'2026-11-26 07:16:36'),(6,12,6,'RIZAL-FINAL-REQUIREMENT.docx','3915ff6347328b7e07696fae414e8af0660f15123acc20d082a12735dc51d65b.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',34137,'2026-11-26 09:18:48'),(7,21,37,'RIZAL-POINTERS (1).docx','840f734d08bb3c3ad638253d1e63733f5a709a21afda6575d1e5320e862e62d6.docx','application/vnd.openxmlformats-officedocument.wordprocessingml.document',1548224,'2026-12-01 09:47:44');
/*!40000 ALTER TABLE `manuscript_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manuscript_panelists`
--

DROP TABLE IF EXISTS `manuscript_panelists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manuscript_panelists` (
  `manuscript_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `assigned_by` bigint unsigned NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`manuscript_id`,`user_id`),
  KEY `manuscript_panelists_user_id_index` (`user_id`),
  KEY `manuscript_panelists_assigned_by_foreign` (`assigned_by`),
  CONSTRAINT `manuscript_panelists_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_panelists_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_panelists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manuscript_panelists`
--

LOCK TABLES `manuscript_panelists` WRITE;
/*!40000 ALTER TABLE `manuscript_panelists` DISABLE KEYS */;
INSERT INTO `manuscript_panelists` VALUES (4,26,25,'2026-11-26 09:16:57');
/*!40000 ALTER TABLE `manuscript_panelists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manuscript_text`
--

DROP TABLE IF EXISTS `manuscript_text`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manuscript_text` (
  `manuscript_id` bigint unsigned NOT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_by` bigint unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`manuscript_id`),
  KEY `manuscript_text_updated_by_foreign` (`updated_by`),
  CONSTRAINT `manuscript_text_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manuscript_text_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manuscript_text`
--

LOCK TABLES `manuscript_text` WRITE;
/*!40000 ALTER TABLE `manuscript_text` DISABLE KEYS */;
INSERT INTO `manuscript_text` VALUES (4,'Coastal communities depend on healthy marine ecosystems for food security and livelihoods. This study examines how community-based resource management can strengthen local stewardship while supporting sustainable income. Findings highlight the importance of inclusive decision-making, accessible training, and consistent support for local organizations.',6,'2026-11-26 08:00:19'),(6,'WOMEN IN THE LIFE OF JOSE RIZAL\n\n\n\nDr. Jose Rizal had significant relationships with several women who inspired, supported, or influenced his personal life, artistic pursuits, and emotional journey.\n\n\n\nDoña Teodora Alonso Realonda \n\nserved as Rizal\'s foundational educator, instilling in him moral discipline, literary appreciation, and academic rigor.\n\n\n\nSegunda Katigbak (1877)\n\nRizal\'s first romance at age 16. A youthful acquaintance that remained unfulfilled as she was already engaged to Manuel Luz.\n\n\n\nLeonor Valenzuela (1878)\n\nHis neighbor while studying in Manila. He courted her using invisible-ink notes made of salt and water, showcasing his creative romantic side.\n\n\n\nLeonor Rivera (1879–1890s): The Great Love\n\nHis long-time sweetheart and cousin. She was his longest relationship (11 years) and the primary inspiration for the character Maria Clara in Noli Me Tangere. Their separation caused him profound heartbreak.\n\n\n\nConsuelo Ortiga y Rey (1882–1883)\n\nDaughter of Don Pablo Ortiga in Madrid. Rizal dedicated a poem to her but withdrew out of respect for his friend Eduardo de Lete.\n\n\n\nO-Sei-San (Seiko Usui) (1888)\n\nA Japanese noblewoman who assisted Rizal in mastering Japanese language, calligraphy, and cultural customs during his 1888 stay in Tokyo.\n\n\n\nGertrude Beckett (1888)\n\nAn Englishwoman in London who assisted Rizal in his artistic sculpting work while he annotated Morga\'s historical Sucesos.\n\n\n\nSuzanne Jacoby(1890)\n\nA Belgian lady in Brussels who hosted Rizal while he was finalizing his second major anti-colonial novel, El Filibusterismo.\n\n\n\nJosephine Bracken (1895–1896): The Dulce Extranjera\n\nRizal\'s Final Companion\n\nAn Irish woman who met Rizal in Dapitan while accompanying her blind adoptive father, George Taufer, for eye medical treatment.\n\nExile Partnership: Lived with Rizal in Dapitan, assisting him with domestic duties, school operation, and community work.\n\nFinal Dedication: immortalized in Rizal\'s final poem, Mi Último Adiós, as his \"sweet foreigner, my friend, my joy.\"\n\n\n\n\n\n\n\nArtwork of Rizal\n\nJose Rizal\'s artistic endeavors encompassed various forms of expression. He was an accomplished artist, showcasing his talents in:\n\nSketching: Rizal was skilled in creating detailed sketches. His drawings captured scenes from daily life, nature, and people, displaying his keen observational skills.\n\nPainting: Rizal created paintings that reflected his thoughts on societal issues. One notable example is his painting \"Sampaguita Vendor,\" which portrayed the struggles of the common Filipino.\n\nSculpture: Rizal sculpted figures like the \"Bust Father Guerrico,\" showcasing his versatility in artistic expression.\n\nThere is no question that, apart from being a hero, a patriot, and writer, Jose Rizal was an artist of high caliber. In his lifetime, he produced no less than 110 works of art: 8 paintings, 51 sketches, 46 sculptures, 2 engineering plans, and 3 maps. He began showing his artistic skills at age 5, surprising his kin with sketches and clay models. In 1869, as a student in his hometown, Rizal earned the admiration of town officials and townsfolk by reproducing a better copy of the Spanish coat-of-arms as emergency replacement to a damaged banner on the eve of the town fiesta. Among his better known works of art are the portraits of Segunda Katigbak and Leonor Rivera, two of his early loves, the curtain art of Dapitan church (1894), Christ Crucified in crayon (1875), painting of Immaculate Conception (1874), the sculptures \"Triumph of Death Over Life\" and \"Triumph of Science Over Death\" in clay, two copies of the Sacred Heart of Jesus in wood and terra cotta, the image of Virgin Mary in wood, the plan for a water system in Dapitan and for a college in Paris. Among his favorite subjects are women, religion, his friends, and places and people he encountered during his travels.\n\n\n\nSampaguita Vendor\n\n\n\nWhich portrayed the struggles of the common Filipino.\n\n\n\n\n\n\n\nSaturnina Rizal\n\n\n\nNeneng stood as the hero\'s second mother, who financially supported his brother\'s education in Europe.\n\n\n\n\n\n\n\n\n\nDapitan Church Curtains\n\n\n\nFor the annual Lenten celebration. In his native city of Barcelona, Spain, a church had one that showed a colonnaded court, viewed from a wide open gate- a scene depicting the court of Pontius.\n\n\n\n\n\nSegunda Katigbak \n\n\n\nAng unang babaeng nagpatibok sa puso ni Jose Rizal.\n\n\n\n\n\n\n\n\n\nLeonor Rivera\n\n\n\nRizal Love for 11years\n\n\n\n\n\n\n\n\n\nChrist Crucified\n\n\n\nPaintings of the subject were usually intended to foster meditation on Christ\'s self-sacrifice, and they thus indicate his suffering by showing him hanging heavily with bowed head and bleeding wounds.\n\n\n\n\n\n\n\n\n\n\n\nImmaculate Conception\n\n\n\nThe doctrine of the Roman Catholic asserts that Mary being the mother of Jesus, was preserved free from the effects of the sin of Adam usually referred to as “original sin” from the first instant of her conception\n\n\n\n\n\nSacred Heart of Jesus\n\n\n\nJose Rizal carved a small image of the Sacred Heart of Jesus when he was a student at Ateneo Municipal de Manila.\n\n\n\n\n\n\n\nVirgin Mary\n\n\n\nMother Mary images hold a special place in the hearts of millions of believers around the world. They not only represent the mother of Jesus Christ, but also symbolize purity, compassion, and love.\n\n\n\n\n\nTerra Cotta (Mother’s revenge)\n\n\n\nThis shows how mothers/parents protect their children no matter the circumstance. In this case, even if the mother is clearly in a physical disadvantage, she still fought for her child.\n\n\n\n\n\nThe Triumph Of Death Over Life\n\n\n\nAng Pagwawagi ng Siyensiya sa Buhay at Kamatayan.\n\n\n\n\n\n\n\n\n\nThe Triumph of Science Over Death\n\n\n\nThe woman stands atop a skull, a symbol of death, to signify the victory that humankind aims to achieve by conquering the bane of death through scientific advancement\n\n\n\n\n\n\n\nOyang Dapitana\n\n\n\nReal name is Leonor, Leonora or Teodora. This woman in the sculpture may be his mother or his former lover.\n\n\n\n\n\n\n\n\n\nBust of Father Jose Guerrico\n\n\n\nOne of the founders of the Jesuit mission in what is now knows as Cotabato, he wrote long letters urging more sympathetic attitude towards muslims.\n\n\n\n\n\n\n\n\n\nSpanish Coat of Arms\n\n\n\nSymbolizes the country and the nation, the old kingdoms of Spain, the Royal Crown, the Imperial Crown.\n\n\n\n\n\n\n\nAlong Suez Canal\n\n\n\nThe opening of the Suez Canal brought the Philippines closer to Spain and Rizal\'s generation made the most out of it.\n\n\n\n\n\n\n\nThese artistic pursuits were not only personal expressions but also served as a means for Rizal to convey his messages and critiques of the social and political climate in the Philippines during his time.\n\n \n\nJose Rizal’s Movie\n\n\n\nMovie Title: José Rizal\n\nRelease Date: June 12, 1998\n\nDirector: Marilou Diaz-Abaya\n\nMain Actor: Cesar Montano as Dr. José Rizal\n\nGenre: Historical and biographical drama\n\n\n\nACCURACY\n\nIN HISTORY\n\nIN HISTORY\n\n\n\nThe Execution\n\nBagumbayan, Dec 30, 1896\n\nRizal was shot by a firing squad after being convicted of rebellion. Accounts say he turned to face upward as he fell.\n\n\n\nA solemn last walk\n\nThe film builds toward his last morning in Fort Santiago and his execution, matching the date and the place.\n\n\n\nNoli and Fili\n\n1887 and 1891\n\nThe Noli (Berlin, 1887) and the Fili (Ghent, 1891) exposed abuses by friars and officials, and the authorities targeted Rizal and his family.\n\n\n\nBooks as the spark\n\nThe film shows the novels angering the friars and Spanish authorities, and the trouble that follows his family.\n\n\n\nExile in Dapitan\n\nDapitan, 1892 to 1896\n\nRizal practiced medicine, taught boys, and built a school, a hospital and a water system. Josephine Bracken arrived in 1895.\n\n\n\nA quieter chapter\n\nThe film shows Rizal as a doctor and teacher in exile, and his relationship with Josephine Bracken.\n\n\n\nImagined Scenes\n\n\n\nNo record of these talks\n\nRizal\'s last hours are known through visitors and his own writings. There is no record of a young indio or of chats with Ibarra and Elias.\n\n\n\nDrama to show his ideas\n\nA young indio and Rizal\'s own characters appear in his cell, which lets the film put his thoughts on screen.\n\n\n\nCompressed Time\n\nSlow, complicated years\n\nRizal spent about ten years abroad in two long trips, and Leonor Rivera waited years before marrying someone else in 1891.\n\nShortened for the screen\n\nMany years and relationships are covered in a few scenes, so events look faster and simpler than they were.\n\n\n\nBagumbayan, Dec 30, 1896\n\nRizal was shot by a firing squad after being convicted of rebellion. Accounts say he turned to face upward as he fell.\n\n\n\n\n\nThe movie teaches us that:\n\nEducation is a powerful tool for changing society.\n\nPatriotism means loving and serving our country.\n\nFreedom and justice are worth fighting for.\n\nA hero does not always need weapons; knowledge and courage can also create change.\n\nRizal\'s legacy continues to inspire Filipinos today.',6,'2026-11-26 08:51:25'),(12,'FINAL REQUIREMENT FOR GE-RIZAL\n\n(Sabayang Pagbigkas)\n\n\n\n\n\nAs part of the course requirement in GE-Rizal, the students are required to have their Talent Presentation in the form of either Speech Choir or Sabayang Pagbigkas, Spoken Poetry, Role- Play, and/or Singing. In line with this, the following rules and guidelines are provided:\n\n\n\n1. The final requirement is Sabayang Pagbigkas/Speech Choir.\n\n2. This is exclusively for students enrolled in GE-Rizal (PA2D, 2FMF, PA2A, 3CSC, PA2B) under 	Ms. Chajanie G. Lopez\n\n3. The Sabayang Pagbigkas will be performed as a group and should not exceed 4 minutes.\n\n4. The piece is “Sa Aking Mga Kabata” as a tribute to our national hero, Dr. Jose Rizal.\n\n5. The said performance must be uploaded as an mp4 or video format to the link provided not later 	than December 04, 2026,\n\n6. The performance will be judged according to the following criteria:\n\n\n\nCriteria for Judging\n\n\n\n\n\nCriteria\n\nDescription\n\nPoints\n\nMastery\n\nMemorization and Familiarization of piece.\n\n10\n\nCostume\n\nAppropriateness of attire\n\n5\n\nContent & Meaning\n\nDepth of message, clarity of theme, coherence of ideas\n\n15\n\nDelivery of Performance\n\nVoice projection, articulation, emotion, expression\n\n15\n\nTimeliness\n\nPerformance falls within the required time limit of 4 minutes.\n\n5\n\nTOTAL\n\n\n\n50 Points\n\n\n\nSa Aking Mga Kabata\n\n\n\nKapagka ang baya’y sadyang umiibig\n\nSa kanyang salitang kaloob ng langit,\n\nSanlang kalayaan nasa ring masapit\n\nKatulad ng ibong nasa himpapawid.\n\n\n\nPagka’t ang salita’y isang kahatulan\n\nSa bayan, sa nayo’t mga kaharian,\n\nAt ang isang tao’y katulad, kabagay\n\nNg alin mang likha noong kalayaan.\n\n\n\nAng hindi magmahal sa kanyang salita\n\nMahigit sa hayop at malansang isda,\n\nKaya ang marapat pagyamaning kusa\n\nNa tulad sa inang tunay na nagpala.\n\n\n\nAng wikang Tagalog tulad din sa Latin\n\nSa Ingles, Kastila at salitang anghel,\n\nSapagka’t ang Poong maalam tumingin\n\nAng siyang naggawad, nagbigay sa atin.\n\n\n\nAng salita nati’y huwad din sa iba\n\nNa may alfabeto at sariling letra,\n\nNa kaya nawala’y dinatnan ng sigwa\n\nAng lunday sa lawa noong dakong una.',6,'2026-11-26 09:19:04'),(21,'WOMEN IN THE LIFE OF JOSE RIZAL\r\n\r\n\r\n\r\nDr. Jose Rizal had significant relationships with several women who inspired, supported, or influenced his personal life, artistic pursuits, and emotional journey.\r\n\r\n\r\n\r\nDoña Teodora Alonso Realonda \r\n\r\nserved as Rizal\'s foundational educator, instilling in him moral discipline, literary appreciation, and academic rigor.\r\n\r\n\r\n\r\nSegunda Katigbak (1877)\r\n\r\nRizal\'s first romance at age 16. A youthful acquaintance that remained unfulfilled as she was already engaged to Manuel Luz.\r\n\r\n\r\n\r\nLeonor Valenzuela (1878)\r\n\r\nHis neighbor while studying in Manila. He courted her using invisible-ink notes made of salt and water, showcasing his creative romantic side.\r\n\r\n\r\n\r\nLeonor Rivera (1879–1890s): The Great Love\r\n\r\nHis long-time sweetheart and cousin. She was his longest relationship (11 years) and the primary inspiration for the character Maria Clara in Noli Me Tangere. Their separation caused him profound heartbreak.\r\n\r\n\r\n\r\nConsuelo Ortiga y Rey (1882–1883)\r\n\r\nDaughter of Don Pablo Ortiga in Madrid. Rizal dedicated a poem to her but withdrew out of respect for his friend Eduardo de Lete.\r\n\r\n\r\n\r\nO-Sei-San (Seiko Usui) (1888)\r\n\r\nA Japanese noblewoman who assisted Rizal in mastering Japanese language, calligraphy, and cultural customs during his 1888 stay in Tokyo.\r\n\r\n\r\n\r\nGertrude Beckett (1888)\r\n\r\nAn Englishwoman in London who assisted Rizal in his artistic sculpting work while he annotated Morga\'s historical Sucesos.\r\n\r\n\r\n\r\nSuzanne Jacoby(1890)\r\n\r\nA Belgian lady in Brussels who hosted Rizal while he was finalizing his second major anti-colonial novel, El Filibusterismo.\r\n\r\n\r\n\r\nJosephine Bracken (1895–1896): The Dulce Extranjera\r\n\r\nRizal\'s Final Companion\r\n\r\nAn Irish woman who met Rizal in Dapitan while accompanying her blind adoptive father, George Taufer, for eye medical treatment.\r\n\r\nExile Partnership: Lived with Rizal in Dapitan, assisting him with domestic duties, school operation, and community work.\r\n\r\nFinal Dedication: immortalized in Rizal\'s final poem, Mi Último Adiós, as his \"sweet foreigner, my friend, my joy.\"\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nArtwork of Rizal\r\n\r\nJose Rizal\'s artistic endeavors encompassed various forms of expression. He was an accomplished artist, showcasing his talents in:\r\n\r\nSketching: Rizal was skilled in creating detailed sketches. His drawings captured scenes from daily life, nature, and people, displaying his keen observational skills.\r\n\r\nPainting: Rizal created paintings that reflected his thoughts on societal issues. One notable example is his painting \"Sampaguita Vendor,\" which portrayed the struggles of the common Filipino.\r\n\r\nSculpture: Rizal sculpted figures like the \"Bust Father Guerrico,\" showcasing his versatility in artistic expression.\r\n\r\nThere is no question that, apart from being a hero, a patriot, and writer, Jose Rizal was an artist of high caliber. In his lifetime, he produced no less than 110 works of art: 8 paintings, 51 sketches, 46 sculptures, 2 engineering plans, and 3 maps. He began showing his artistic skills at age 5, surprising his kin with sketches and clay models. In 1869, as a student in his hometown, Rizal earned the admiration of town officials and townsfolk by reproducing a better copy of the Spanish coat-of-arms as emergency replacement to a damaged banner on the eve of the town fiesta. Among his better known works of art are the portraits of Segunda Katigbak and Leonor Rivera, two of his early loves, the curtain art of Dapitan church (1894), Christ Crucified in crayon (1875), painting of Immaculate Conception (1874), the sculptures \"Triumph of Death Over Life\" and \"Triumph of Science Over Death\" in clay, two copies of the Sacred Heart of Jesus in wood and terra cotta, the image of Virgin Mary in wood, the plan for a water system in Dapitan and for a college in Paris. Among his favorite subjects are women, religion, his friends, and places and people he encountered during his travels.\r\n\r\n\r\n\r\nSampaguita Vendor\r\n\r\n\r\n\r\nWhich portrayed the struggles of the common Filipino.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nSaturnina Rizal\r\n\r\n\r\n\r\nNeneng stood as the hero\'s second mother, who financially supported his brother\'s education in Europe.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nDapitan Church Curtains\r\n\r\n\r\n\r\nFor the annual Lenten celebration. In his native city of Barcelona, Spain, a church had one that showed a colonnaded court, viewed from a wide open gate- a scene depicting the court of Pontius.\r\n\r\n\r\n\r\n\r\n\r\nSegunda Katigbak \r\n\r\n\r\n\r\nAng unang babaeng nagpatibok sa puso ni Jose Rizal.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nLeonor Rivera\r\n\r\n\r\n\r\nRizal Love for 11years\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nChrist Crucified\r\n\r\n\r\n\r\nPaintings of the subject were usually intended to foster meditation on Christ\'s self-sacrifice, and they thus indicate his suffering by showing him hanging heavily with bowed head and bleeding wounds.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nImmaculate Conception\r\n\r\n\r\n\r\nThe doctrine of the Roman Catholic asserts that Mary being the mother of Jesus, was preserved free from the effects of the sin of Adam usually referred to as “original sin” from the first instant of her conception\r\n\r\n\r\n\r\n\r\n\r\nSacred Heart of Jesus\r\n\r\n\r\n\r\nJose Rizal carved a small image of the Sacred Heart of Jesus when he was a student at Ateneo Municipal de Manila.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nVirgin Mary\r\n\r\n\r\n\r\nMother Mary images hold a special place in the hearts of millions of believers around the world. They not only represent the mother of Jesus Christ, but also symbolize purity, compassion, and love.\r\n\r\n\r\n\r\n\r\n\r\nTerra Cotta (Mother’s revenge)\r\n\r\n\r\n\r\nThis shows how mothers/parents protect their children no matter the circumstance. In this case, even if the mother is clearly in a physical disadvantage, she still fought for her child.\r\n\r\n\r\n\r\n\r\n\r\nThe Triumph Of Death Over Life\r\n\r\n\r\n\r\nAng Pagwawagi ng Siyensiya sa Buhay at Kamatayan.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nThe Triumph of Science Over Death\r\n\r\n\r\n\r\nThe woman stands atop a skull, a symbol of death, to signify the victory that humankind aims to achieve by conquering the bane of death through scientific advancement\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nOyang Dapitana\r\n\r\n\r\n\r\nReal name is Leonor, Leonora or Teodora. This woman in the sculpture may be his mother or his former lover.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nBust of Father Jose Guerrico\r\n\r\n\r\n\r\nOne of the founders of the Jesuit mission in what is now knows as Cotabato, he wrote long letters urging more sympathetic attitude towards muslims.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nSpanish Coat of Arms\r\n\r\n\r\n\r\nSymbolizes the country and the nation, the old kingdoms of Spain, the Royal Crown, the Imperial Crown.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nAlong Suez Canal\r\n\r\n\r\n\r\nThe opening of the Suez Canal brought the Philippines closer to Spain and Rizal\'s generation made the most out of it.\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nThese artistic pursuits were not only personal expressions but also served as a means for Rizal to convey his messages and critiques of the social and political climate in the Philippines during his time.\r\n\r\n \r\n\r\nJose Rizal’s Movie\r\n\r\n\r\n\r\nMovie Title: José Rizal\r\n\r\nRelease Date: June 12, 1998\r\n\r\nDirector: Marilou Diaz-Abaya\r\n\r\nMain Actor: Cesar Montano as Dr. José Rizal\r\n\r\nGenre: Historical and biographical drama\r\n\r\n\r\n\r\nACCURACY\r\n\r\nIN HISTORY\r\n\r\nIN HISTORY\r\n\r\n\r\n\r\nThe Execution\r\n\r\nBagumbayan, Dec 30, 1896\r\n\r\nRizal was shot by a firing squad after being convicted of rebellion. Accounts say he turned to face upward as he fell.\r\n\r\n\r\n\r\nA solemn last walk\r\n\r\nThe film builds toward his last morning in Fort Santiago and his execution, matching the date and the place.\r\n\r\n\r\n\r\nNoli and Fili\r\n\r\n1887 and 1891\r\n\r\nThe Noli (Berlin, 1887) and the Fili (Ghent, 1891) exposed abuses by friars and officials, and the authorities targeted Rizal and his family.\r\n\r\n\r\n\r\nBooks as the spark\r\n\r\nThe film shows the novels angering the friars and Spanish authorities, and the trouble that follows his family.\r\n\r\n\r\n\r\nExile in Dapitan\r\n\r\nDapitan, 1892 to 1896\r\n\r\nRizal practiced medicine, taught boys, and built a school, a hospital and a water system. Josephine Bracken arrived in 1895.\r\n\r\n\r\n\r\nA quieter chapter\r\n\r\nThe film shows Rizal as a doctor and teacher in exile, and his relationship with Josephine Bracken.\r\n\r\n\r\n\r\nImagined Scenes\r\n\r\n\r\n\r\nNo record of these talks\r\n\r\nRizal\'s last hours are known through visitors and his own writings. There is no record of a young indio or of chats with Ibarra and Elias.\r\n\r\n\r\n\r\nDrama to show his ideas\r\n\r\nA young indio and Rizal\'s own characters appear in his cell, which lets the film put his thoughts on screen.\r\n\r\n\r\n\r\nCompressed Time\r\n\r\nSlow, complicated years\r\n\r\nRizal spent about ten years abroad in two long trips, and Leonor Rivera waited years before marrying someone else in 1891.\r\n\r\nShortened for the screen\r\n\r\nMany years and relationships are covered in a few scenes, so events look faster and simpler than they were.\r\n\r\n\r\n\r\nBagumbayan, Dec 30, 1896\r\n\r\nRizal was shot by a firing squad after being convicted of rebellion. Accounts say he turned to face upward as he fell.\r\n\r\n\r\n\r\n\r\n\r\nThe movie teaches us that:\r\n\r\nEducation is a powerful tool for changing society.\r\n\r\nPatriotism means loving and serving our country.\r\n\r\nFreedom and justice are worth fighting for.\r\n\r\nA hero does not always need weapons; knowledge and courage can also create change.\r\n\r\nRizal\'s legacy continues to inspire Filipinos today.',37,'2026-12-01 09:47:44');
/*!40000 ALTER TABLE `manuscript_text` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manuscripts`
--

DROP TABLE IF EXISTS `manuscripts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `manuscripts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','submitted','in_review','revision','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `manuscripts_owner_id_index` (`owner_id`),
  KEY `manuscripts_status_index` (`status`),
  CONSTRAINT `manuscripts_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manuscripts`
--

LOCK TABLES `manuscripts` WRITE;
/*!40000 ALTER TABLE `manuscripts` DISABLE KEYS */;
INSERT INTO `manuscripts` VALUES (1,1,'Community-Based Coastal Resource Management','College of Science and Mathematics','in_review','2026-11-26 06:10:56'),(2,1,'Digital Learning Readiness in Rural Communities','College of Teacher Education','revision','2026-11-26 06:10:56'),(3,1,'Sustainable Livelihoods and Local Enterprise','College of Business and Management','completed','2026-11-26 06:10:56'),(4,6,'Coastal Resource Management and Community Livelihoods','College of Science and Mathematics','in_review','2026-11-26 08:01:38'),(6,6,'Rizal','CITE','in_review','2026-11-26 08:51:25'),(12,6,'FINAL REQUIREMENTS','CITE','submitted','2026-11-29 12:28:56'),(21,37,'Manuscript','CITE','draft','2026-12-01 09:47:44');
/*!40000 ALTER TABLE `manuscripts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `severity` enum('info','success','attention') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notifications_code_unique` (`code`),
  KEY `notifications_read_at_index` (`read_at`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'welcome-admin','Welcome to your admin workspace','Your dashboard is ready. Manage researcher accounts and monitor activity from the sidebar.','success','2026-11-26 06:18:53',NULL),(2,'sample-records-ready','Sample manuscripts are ready','Three sample manuscript records have been added to help you explore the review workspace.','info','2026-11-26 06:18:53',NULL),(23,'account-pending-36','Account approval required','Locky Miky (locky@gmail.com) created an account and is waiting for approval.','attention','2026-11-29 16:11:42',NULL),(24,'account-status-36-70211873ba','Account access updated','Locky Miky (locky@gmail.com) changed from Awaiting approval to Active.','info','2026-11-29 16:12:14',NULL),(25,'account-pending-37','Account approval required','Analyn Libaton (analyn@gmail.com) created an account and is waiting for approval.','attention','2026-12-01 09:44:38',NULL),(26,'account-status-37-116608f76c','Account access updated','Analyn Libaton (analyn@gmail.com) changed from Awaiting approval to Active.','info','2026-12-01 09:45:38',NULL),(29,'account-pending-45','Account approval required','Benjh Cyrus M. Bonggal (sairus143143@gmail.com) created an account and is waiting for approval.','attention','2026-12-07 15:27:08',NULL),(30,'account-status-45-cdc1082e0e','Account access updated','Benjh Cyrus M. Bonggal (sairus143143@gmail.com) changed from Awaiting approval to Active.','info','2026-12-07 15:27:33',NULL);
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `panel_schedules`
--

DROP TABLE IF EXISTS `panel_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `panel_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manuscript_id` bigint unsigned NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `venue_or_link` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `agenda` varchar(3000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `panel_schedules_manuscript_id_unique` (`manuscript_id`),
  KEY `panel_schedules_created_by_foreign` (`created_by`),
  CONSTRAINT `panel_schedules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `panel_schedules_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `panel_schedules`
--

LOCK TABLES `panel_schedules` WRITE;
/*!40000 ALTER TABLE `panel_schedules` DISABLE KEYS */;
/*!40000 ALTER TABLE `panel_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `password_reset_tokens_token_hash_unique` (`token_hash`),
  KEY `password_reset_tokens_user_id_index` (`user_id`),
  CONSTRAINT `password_reset_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
INSERT INTO `password_reset_tokens` VALUES (1,45,'3c0991fca8eba0cfec09b474201807470a986cb92eeb9fafb784c3458cea86ff','2026-12-07 07:58:10','2026-12-07 15:28:16','2026-12-07 15:28:10'),(2,45,'23eb88f98254521b8e984fd658d4ef47fa3aea51e8718a3c677ebb5270c7532b','2026-12-07 07:58:16','2026-12-07 16:03:23','2026-12-07 15:28:16'),(3,45,'71d5d0527331cd0a82378a83bff4783cfbffddd6cbe36602b5dc2aefd5207c97','2026-12-07 08:33:23','2026-12-07 16:09:02','2026-12-07 16:03:23'),(4,45,'55ad516cba0f317aa7b6ed51c1584b405ba08126d94cb9785483f4776c242bfc','2026-12-07 08:39:02','2026-12-07 16:09:35','2026-12-07 16:09:02'),(5,45,'633b759c4fd86b20b6cddbac80c28957bfc26814ec946fc93fc7744d23fe4101','2026-12-07 08:39:35','2026-12-07 16:13:34','2026-12-07 16:09:35'),(6,45,'0af8aaebbd707aced34319458ec5a3c8be8d38a2ac286083311fabdaf243a3ee','2026-12-07 08:43:34','2026-12-07 16:38:04','2026-12-07 16:13:34'),(7,45,'7356627919f0d1c03630ac538112124e8c48e58a4509949a905ce40819638b7d','2026-12-07 09:08:04','2026-12-07 16:40:27','2026-12-07 16:38:04'),(8,45,'df3c90f2ab92b14ff7f019788b422b35dde4e7617948b5501573c1b9be9c002b','2026-12-07 17:10:27','2026-12-07 16:56:45','2026-12-07 16:40:27'),(9,45,'8b8fd59e4af5465269aaa4612611090cd02dc67e724d1a8eda161d95e9b17c11','2026-12-07 17:26:45','2026-12-07 16:57:14','2026-12-07 16:56:45');
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `research_teams`
--

DROP TABLE IF EXISTS `research_teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `research_teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `research_teams_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `research_teams`
--

LOCK TABLES `research_teams` WRITE;
/*!40000 ALTER TABLE `research_teams` DISABLE KEYS */;
INSERT INTO `research_teams` VALUES (1,'NEMSU Research Team Alpha','College of Science and Mathematics','2026-11-26 06:34:59');
/*!40000 ALTER TABLE `research_teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_manuscripts`
--

DROP TABLE IF EXISTS `team_manuscripts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_manuscripts` (
  `team_id` bigint unsigned NOT NULL,
  `manuscript_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`team_id`,`manuscript_id`),
  KEY `team_manuscripts_manuscript_id_foreign` (`manuscript_id`),
  CONSTRAINT `team_manuscripts_manuscript_id_foreign` FOREIGN KEY (`manuscript_id`) REFERENCES `manuscripts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_manuscripts_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `research_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_manuscripts`
--

LOCK TABLES `team_manuscripts` WRITE;
/*!40000 ALTER TABLE `team_manuscripts` DISABLE KEYS */;
INSERT INTO `team_manuscripts` VALUES (1,4),(1,12);
/*!40000 ALTER TABLE `team_manuscripts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `member_role` enum('student','adviser','panelist','coordinator') COLLATE utf8mb4_unicode_ci NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`team_id`,`user_id`),
  KEY `team_members_user_id_index` (`user_id`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `research_teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` VALUES (1,6,'student','2026-11-26 06:34:59'),(1,12,'adviser','2026-11-26 07:54:44'),(1,25,'coordinator','2026-11-26 09:11:05'),(1,26,'panelist','2026-11-26 09:11:05'),(1,34,'panelist','2026-11-29 15:07:23'),(1,35,'panelist','2026-11-29 15:07:23'),(1,36,'student','2026-11-29 16:12:24');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_notifications`
--

DROP TABLE IF EXISTS `user_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `severity` enum('info','success','attention') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_notifications_user_code_unique` (`user_id`,`code`),
  KEY `user_notifications_read_at_index` (`user_id`,`read_at`),
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_notifications`
--

LOCK TABLES `user_notifications` WRITE;
/*!40000 ALTER TABLE `user_notifications` DISABLE KEYS */;
INSERT INTO `user_notifications` VALUES (1,6,'researcher-welcome','Welcome to your research workspace','Your team workspace is ready. Upload a manuscript, add its text for anchored feedback, and invite your review team.','success','2026-11-26 06:34:59',NULL),(5,12,'adviser-welcome','Welcome to your adviser workspace','You are assigned to NEMSU Research Team Alpha. Open Review manuscripts to read papers and give revision feedback.','success','2026-11-26 07:54:44',NULL),(13,6,'comment-5-6','New feedback on a manuscript','Mark commented on \"Coastal Resource Management and Community Livelihoods\".','info','2026-11-26 08:03:43','2026-11-26 08:04:09'),(46,6,'panelists-assigned-4-a04d8451be84-6','Panelist review assigned','Panelist review has been assigned for \"Coastal Resource Management and Community Livelihoods\".','info','2026-11-26 09:16:57',NULL),(47,12,'panelists-assigned-4-a04d8451be84-12','Panelist review assigned','Panelist review has been assigned for \"Coastal Resource Management and Community Livelihoods\".','info','2026-11-26 09:16:57',NULL),(48,26,'panelists-assigned-4-a04d8451be84-26','Panelist review assigned','Panelist review has been assigned for \"Coastal Resource Management and Community Livelihoods\".','info','2026-11-26 09:16:57','2026-11-26 09:17:32'),(49,12,'submission-12-21b2f4330cf1-12','Manuscript submitted for coordinator review','Cyrus submitted \"FINAL REQUIREMENTS\" for review.','attention','2026-11-26 09:19:04',NULL),(50,25,'submission-12-21b2f4330cf1-25','Manuscript submitted for coordinator review','Cyrus submitted \"FINAL REQUIREMENTS\" for review.','attention','2026-11-26 09:19:04',NULL),(94,6,'status-12-19e7f61722c0-6','Manuscript review status updated','Mark changed \"FINAL REQUIREMENTS\" to Needs revision.','attention','2026-11-29 06:10:50',NULL),(95,25,'status-12-19e7f61722c0-25','Manuscript review status updated','Mark changed \"FINAL REQUIREMENTS\" to Needs revision.','attention','2026-11-29 06:10:50',NULL),(96,6,'comment-9-6','New feedback on a manuscript','Mark commented on \"FINAL REQUIREMENTS\".','info','2026-11-29 12:09:31',NULL),(97,25,'comment-9-25','New feedback on a manuscript','Mark commented on \"FINAL REQUIREMENTS\".','info','2026-11-29 12:09:31',NULL),(98,12,'submission-12-773903118f78-12','Manuscript submitted for coordinator review','Cyrus submitted \"FINAL REQUIREMENTS\" for review.','attention','2026-11-29 12:28:56',NULL),(99,25,'submission-12-773903118f78-25','Manuscript submitted for coordinator review','Cyrus submitted \"FINAL REQUIREMENTS\" for review.','attention','2026-11-29 12:28:56',NULL),(100,36,'account-pending','Account request received','Your account is waiting for administrator approval. You can log in after it is approved.','info','2026-11-29 16:11:42',NULL),(101,37,'account-pending','Account request received','Your account is waiting for administrator approval. You can log in after it is approved.','info','2026-12-01 09:44:38',NULL),(104,45,'account-pending','Account request received','Your account is waiting for administrator approval. You can log in after it is approved.','info','2026-12-07 15:27:08',NULL);
/*!40000 ALTER TABLE `user_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_image` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('admin','researcher','reviewer','adviser','panelist','coordinator') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'researcher',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `account_status` enum('pending','active','suspended','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'NEMSU Administrator','admin@gmail.com','$2y$10$pBxQE2evMnM4AV/tAfpSuukcLjTKQnIuSHY00OzPcZFAhY5EibM6m',NULL,'admin','2026-11-26 06:10:56',NULL,'active'),(6,'Cyrus','cyrus@gmail.com','$2y$10$CGez3bJudCGcHpiJTOSyO./J1GJuhj4vOH50SAgGGMqhGp2P3eqka','f4428e0b04a18bf56271451fe9d89f24b8a816f814877fef4e4c85a19472bbcd.png','researcher','2026-11-26 06:34:59',NULL,'active'),(12,'Mark','mark@gmail.com','$2y$10$pF8aXhjRfOt1ta7AzlSvpOkMFRj/hBCVtyliP41gnOT5oWTtAjwXK','3a61fe372ac22c1a9a350cc28c90b0484240e28b7c243721715d69146c2baccc.jpg','adviser','2026-11-26 07:54:44',NULL,'active'),(25,'NEMSU Coordinator','John@gmail.com','$2y$10$jTQpTOleNdous8iIXEy3feKDAesBzWRkiTTcPYQ4uxzsDCD7c5wh6',NULL,'coordinator','2026-11-26 09:11:04',NULL,'active'),(26,'NEMSU Panelist','Miya@gmail.com','$2y$10$XiQ7Qw0E5IN6Xxv/UqgJ4uQ1/GrR4Sxn2.RpILge/1A.WI3HV8S7e',NULL,'panelist','2026-11-26 09:11:04',NULL,'active'),(34,'JohnMik','JohnMik@gmail.com','$2y$10$Z7h6fs4SMErVsR7j0z7KaepdjzflZDohCEJYykNyetjA324a5PY.e',NULL,'panelist','2026-11-29 15:07:23',NULL,'active'),(35,'Lusey','lusey@gmail.com','$2y$10$sP/McTIwvjDjMj84DWpYGOwQKC1n6n0cGdWFrzQIDX0mJebnVlXB2',NULL,'panelist','2026-11-29 15:07:23',NULL,'active'),(36,'Locky Miky','locky@gmail.com','$2y$12$EN6jg4fxtDb60I01IihDJeSewi0gOqVAa4HFCTxAf2a2sCw.FubAi',NULL,'researcher','2026-11-29 16:11:42',NULL,'active'),(37,'Analyn Libaton','analyn@gmail.com','$2y$12$v2Snn/qH6jgfxJ/PO1/uieYUD0w6DcRdgc8bW9ebOiaq2NALFemV2',NULL,'researcher','2026-12-01 09:44:38',NULL,'active'),(45,'Benjh Cyrus M. Bonggal','sairus143143@gmail.com','$2y$10$Y3lAkhorh.3BNCqfuHK3zu0Ia.gT5yCppMrOPRtJNuA5rrUCuHwPm',NULL,'researcher','2026-12-07 15:27:08',NULL,'active');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'nemsu_manuscript_review'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-08  1:26:32
