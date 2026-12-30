-- Shifaa Pharmacy: the database with demonstration data.
-- Import it in phpMyAdmin; it creates the shifaa_pharmacy database and replaces its tables.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `shifaa_pharmacy` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `shifaa_pharmacy`;
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `module` varchar(40) NOT NULL,
  `action` varchar(60) NOT NULL,
  `description` varchar(500) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_date` (`user_id`,`created_at`),
  KEY `idx_date` (`created_at`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `requires_expiry` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Tablets','',1),(2,'Capsules','',1),(3,'Syrups','',1),(4,'Injections','',1),(5,'Antibiotics','',1),(6,'Vitamins','',1),(7,'Medical Equipment','',0),(8,'Other','',1);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `lab_result_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lab_result_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lab_test_id` int(10) unsigned NOT NULL,
  `status` varchar(20) NOT NULL,
  `result_value` varchar(255) NOT NULL DEFAULT '',
  `unit` varchar(40) NOT NULL DEFAULT '',
  `reference_range` varchar(120) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `lab_test_id` (`lab_test_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `lab_result_history_ibfk_1` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`),
  CONSTRAINT `lab_result_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `lab_result_history` WRITE;
/*!40000 ALTER TABLE `lab_result_history` DISABLE KEYS */;
INSERT INTO `lab_result_history` VALUES (1,1,'Negative','','','',1,'2026-12-28 06:27:50');
/*!40000 ALTER TABLE `lab_result_history` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `lab_tests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lab_tests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `test_code` varchar(20) DEFAULT NULL,
  `patient_id` int(10) unsigned NOT NULL,
  `test_name` varchar(120) NOT NULL,
  `category` varchar(80) NOT NULL DEFAULT '',
  `sample_type` varchar(60) NOT NULL DEFAULT '',
  `test_date` date NOT NULL,
  `assigned_to` int(10) unsigned DEFAULT NULL,
  `status` enum('Pending','Positive','Negative','Completed') NOT NULL DEFAULT 'Pending',
  `result_value` varchar(255) NOT NULL DEFAULT '',
  `unit` varchar(40) NOT NULL DEFAULT '',
  `reference_range` varchar(120) NOT NULL DEFAULT '',
  `notes` text DEFAULT NULL,
  `resulted_by` int(10) unsigned DEFAULT NULL,
  `resulted_at` datetime DEFAULT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `test_code` (`test_code`),
  KEY `idx_status` (`status`),
  KEY `idx_date` (`test_date`),
  KEY `patient_id` (`patient_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `resulted_by` (`resulted_by`),
  KEY `verified_by` (`verified_by`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `lab_tests_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `lab_tests_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_tests_ibfk_3` FOREIGN KEY (`resulted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_tests_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lab_tests_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `lab_tests` WRITE;
/*!40000 ALTER TABLE `lab_tests` DISABLE KEYS */;
INSERT INTO `lab_tests` VALUES (1,'LT-000001',1,'Malaria (Blood smear)','Parasitology','Blood','2026-12-28',1,'Negative','','','','',1,'2026-12-28 06:27:50',1,'2026-12-28 06:35:38',1,'2026-12-28 06:25:54');
/*!40000 ALTER TABLE `lab_tests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(190) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_attempt` (`identifier`,`ip`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `medicine_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medicine_batches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `medicine_id` int(10) unsigned NOT NULL,
  `batch_number` varchar(80) NOT NULL,
  `manufacturing_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `purchase_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_batch` (`medicine_id`,`batch_number`),
  KEY `idx_expiry` (`expiry_date`),
  CONSTRAINT `medicine_batches_ibfk_1` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `medicine_batches` WRITE;
/*!40000 ALTER TABLE `medicine_batches` DISABLE KEYS */;
INSERT INTO `medicine_batches` VALUES (1,1,'MED-00001-1',NULL,'2028-11-28',8,9.00,'2026-12-28 06:09:03'),(2,2,'MED-00002-1',NULL,'2027-12-28',19,12.00,'2026-12-28 06:16:38');
/*!40000 ALTER TABLE `medicine_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `medicines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medicines` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `generic_name` varchar(150) NOT NULL DEFAULT '',
  `code` varchar(60) NOT NULL,
  `barcode` varchar(80) DEFAULT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `manufacturer` varchar(150) NOT NULL DEFAULT '',
  `supplier_id` int(10) unsigned DEFAULT NULL,
  `purchase_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `min_stock` int(10) unsigned NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `image` varchar(60) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `idx_name` (`name`),
  KEY `category_id` (`category_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `medicines_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medicines_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medicines_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `medicines` WRITE;
/*!40000 ALTER TABLE `medicines` DISABLE KEYS */;
INSERT INTO `medicines` VALUES (1,'Vetimine B12','','MED-00001',NULL,6,'',NULL,9.00,10.50,12,'Waxa uu  u  fican yahy','8d91877893e1fb7d7ed5a83d6cbe505b.jpg',1,'2026-12-28 06:05:42',NULL),(2,'Vetimine C','','MED-00002',NULL,6,'',NULL,12.00,14.00,10,'Waxa mid fican','7383286fe64eb08bcb991a54609e77b1.jpg',1,'2026-12-28 06:16:38',NULL);
/*!40000 ALTER TABLE `medicines` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notification_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_reads` (
  `notification_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`notification_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notification_reads_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notification_reads` WRITE;
/*!40000 ALTER TABLE `notification_reads` DISABLE KEYS */;
INSERT INTO `notification_reads` VALUES (1,1),(2,1),(3,1),(4,1),(6,1);
/*!40000 ALTER TABLE `notification_reads` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `dedupe_key` varchar(80) NOT NULL,
  `type` enum('low_stock','expired','near_expiry','sale','lab_pending') NOT NULL,
  `title` varchar(120) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(190) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `dedupe_key` (`dedupe_key`),
  KEY `idx_type_date` (`type`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'low:1','low_stock','Low stock','Vetimine B12: 8 left (minimum 12)','stock.php?q=Vetimine+B12','2026-12-28 06:05:42'),(2,'sale:1','sale','New sale','INV-20261228-00001 for $10.00','receipt.php?id=1','2026-12-28 06:13:18'),(3,'sale:2','sale','New sale','INV-20261228-00002 for $38.50','receipt.php?id=2','2026-12-28 06:19:00'),(4,'sale:3','sale','New sale','INV-20261228-00003 for $14.00','receipt.php?id=3','2026-12-28 06:23:22'),(6,'sale:4','sale','New sale','INV-20261229-00004 for $42.00','receipt.php?id=4','2026-12-29 20:05:22');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patients` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `patient_code` varchar(20) DEFAULT NULL,
  `full_name` varchar(120) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `age` tinyint(3) unsigned NOT NULL,
  `phone` varchar(30) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL DEFAULT '',
  `registration_date` date NOT NULL,
  `referring_doctor` varchar(120) NOT NULL DEFAULT '',
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_code` (`patient_code`),
  KEY `idx_name` (`full_name`),
  KEY `idx_reg` (`registration_date`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (1,'PT-000001','Test Patient 1','Male',22,'','','2026-12-28','','',1,'2026-12-28 06:25:06');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `remember_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `remember_tokens` (
  `selector` char(24) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`selector`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `remember_tokens` WRITE;
/*!40000 ALTER TABLE `remember_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `remember_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_key` varchar(50) NOT NULL,
  PRIMARY KEY (`role_id`,`permission_key`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,'access_pos'),(1,'add_medicines'),(1,'add_stock'),(1,'create_sales'),(1,'edit_medicines'),(1,'manage_categories'),(1,'print_receipts'),(1,'update_stock'),(1,'view_dashboard'),(1,'view_medicines'),(1,'view_sales_history'),(1,'view_stock'),(1,'view_stock_history'),(1,'view_suppliers'),(2,'access_pos'),(2,'create_sales'),(2,'print_receipts'),(3,'add_lab_tests'),(3,'enter_lab_results'),(3,'print_lab_reports'),(3,'register_patients'),(3,'view_patients'),(4,'add_medicines'),(4,'add_stock'),(4,'update_stock'),(4,'view_medicines'),(4,'view_stock'),(4,'view_stock_history'),(4,'view_suppliers');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Pharmacist','Manages medicines and stock, and serves customers'),(2,'Cashier','Sells at the counter only'),(3,'Laboratory Technician','Registers patients, runs tests and enters results'),(4,'Stock Keeper','Receives and counts stock');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` int(10) unsigned NOT NULL,
  `medicine_id` int(10) unsigned NOT NULL,
  `batch_id` int(10) unsigned NOT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  KEY `medicine_id` (`medicine_id`),
  KEY `batch_id` (`batch_id`),
  CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  CONSTRAINT `sale_items_ibfk_3` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (1,1,1,1,'Vetimine B12',1,10.50,9.00,10.50),(2,2,1,1,'Vetimine B12',1,10.50,9.00,10.50),(3,2,2,2,'Vetimine C',2,14.00,12.00,28.00),(4,3,2,2,'Vetimine C',1,14.00,12.00,14.00),(5,4,2,2,'Vetimine C',3,14.00,12.00,42.00);
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(40) NOT NULL,
  `client_token` char(32) NOT NULL,
  `customer_name` varchar(120) NOT NULL DEFAULT '',
  `customer_phone` varchar(30) NOT NULL DEFAULT '',
  `subtotal` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL,
  `change_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('Cash','Mobile Money','Other') NOT NULL,
  `payment_reference` varchar(80) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  UNIQUE KEY `client_token` (`client_token`),
  KEY `idx_date` (`created_at`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,'INV-20261228-00001','4a45369a4e545da910035e02d5293f14','','',10.50,0.50,10.00,10.00,0.00,'Mobile Money','',1,'2026-12-28 06:13:18'),(2,'INV-20261228-00002','47cefc130077b2fcd03531f15db68ab8','','',38.50,0.00,38.50,38.50,0.00,'Mobile Money','',1,'2026-12-28 06:19:00'),(3,'INV-20261228-00003','625c0811f9b2aa02bffa76eede133ee5','','',14.00,0.00,14.00,14.00,0.00,'Mobile Money','',2,'2026-12-28 06:23:22'),(4,'INV-20261229-00004','95a5efd29b597dab14529c46b0893722','','',42.00,0.00,42.00,42.00,0.00,'Mobile Money','',1,'2026-12-29 20:05:22');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` text NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('address',''),('currency','$'),('email',''),('installed_at','2026-12-27 16:10:45'),('near_expiry_days','90'),('pharmacy_name','Shifaa Pharmacy'),('phone',''),('receipt_footer','Thank you. We wish you good health.'),('schema_version','4'),('slogan','A Promise for Quality'),('timezone','Africa/Nairobi');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `title` varchar(80) NOT NULL,
  `body` text NOT NULL,
  `show_medicines` tinyint(1) NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_pages` WRITE;
/*!40000 ALTER TABLE `site_pages` DISABLE KEYS */;
INSERT INTO `site_pages` VALUES (1,'home','Home','Your medicines and your laboratory tests in one place. See our prices and what is in stock before you leave home.\n\n## Why choose Shifaa\n- Safe medicines: We record the expiration date of every delivery, and expired stock cannot be sold.\n- Clear prices: The price of every medicine is on this website, so you know the cost before you come.\n- Our own laboratory: Have your test done where you buy your medicine, and take home a printed report.\n- Easy payment: Pay with Mobile Money and receive a receipt that lists every item.\n\n## How to buy your medicine\n1. Find it: Search by name or choose a category to see the price and whether it is available.\n2. Visit us: Come to the pharmacy and show your prescription if you have one.\n3. Pay and collect: Pay with Mobile Money, then take your medicine and your receipt.\n\n## Common questions\n? How do I know a medicine is in stock?\nLook for the green \"Available\" label on the medicine. It follows our real stock and changes as medicines are sold.\n? Can I order on this website?\nNot at the moment. The website shows prices and availability, and you buy at the pharmacy.\n? Do I need an account to see the medicines?\nNo. Everyone can browse the medicines and prices. Accounts are for our staff only.\n\n! Need a medicine today? See what is available now, then visit us to collect it.',1,1,1),(2,'services','Services','From everyday tablets to laboratory tests, our pharmacy and laboratory work together to look after you and your family.\n\n## Pharmacy\n- Tablets and capsules: Medicines for everyday and long-term needs, with the price shown for each one.\n- Syrups: Liquid medicines for children and for adults who find tablets hard to swallow.\n- Antibiotics: Bring your prescription, and finish the full course your doctor gave you.\n- Injections: Injectable medicines, stored with their batch and expiration date on record.\n- Vitamins: Supplements to use alongside a healthy diet.\n- Medical equipment: Health supplies and devices to use at home.\n\n## Laboratory tests\n- Blood tests: Complete blood count, haemoglobin, blood group and ESR.\n- Sugar and cholesterol: Blood glucose, HbA1c and total cholesterol.\n- Infections: Malaria, typhoid, H. pylori and hepatitis B and C.\n- Urine and stool: Urinalysis and stool examination.\n- Kidney and hormones: Creatinine and thyroid (TSH).\n- Printed report: Your result on paper with its reference range, ready to show your doctor.\n\n## How a laboratory test works\n1. Register: We write down your details and give you a patient number.\n2. Give a sample: Our staff take the sample that your test needs.\n3. We test and check: The result is entered and then verified by authorized staff.\n4. Take your report: You receive a printed report to keep or to show your doctor.\n\n! Not sure which medicine or test you need? Visit us and ask our staff.',0,1,2),(3,'about','About us','Shifaa Pharmacy is a pharmacy with its own laboratory. The word \"shifaa\" means healing, and that is what we work for every day.\n\n## Our promise\n- Our mission: To give people safe medicines and reliable laboratory results at clear prices.\n- Our vision: A community where good medicine and testing are easy for everyone to reach.\n- Our slogan: \"A Promise for Quality\" guides how we buy, store, sell and test.\n\n## How we keep you safe\n- Expiration dates: Our system warns us before a medicine expires and blocks expired stock from being sold.\n- Known suppliers: We record which supplier each delivery came from, so it can be traced.\n- Checked results: Laboratory results are verified by authorized staff, and every change is recorded.\n- Your privacy: Patient records are open only to staff who need them for their work.\n\n## What you can expect from us\n- Friendly staff: Ask us anything about your medicine. We take the time to explain.\n- Honest answers: If we do not have what you need, this website and our staff will tell you so.\n- A receipt every time: Each sale is recorded, so you always know what you bought and what you paid.\n\n! See the quality for yourself. Browse our medicines and prices.',0,1,3),(4,'contact','Contact','We are happy to help with a medicine, a price or a laboratory test. Visit us and talk to our staff.\n\n## What we can help you with\n- Medicines and prices: Ask if we have your medicine, what it costs and what else is available.\n- Laboratory tests: Ask which sample your test needs and how to prepare for it.\n- Your receipt or report: Ask about a sale or a laboratory report you received from us.\n\n## Before you visit\n- Your prescription: Bring the paper from your doctor, or the box of the medicine you use now.\n- Your patient number: If you have been tested here before, it helps us find your record quickly.\n- Your phone: We accept Mobile Money, so make sure you have enough balance.\n\n## Common questions\n? Can I ask about a medicine without a prescription?\nYes. Our staff will tell you whether we have it and whether you need to see a doctor first.\n? Can someone else collect my laboratory report?\nPlease ask our staff first. We protect your results, so we need to know who may collect them.\n? What if the medicine I need is out of stock?\nAsk our staff. They can tell you what is available, and your doctor can advise you on a replacement.\n? What should I do in an emergency?\nGo to the nearest hospital straight away. Do not wait for the pharmacy.\n\n! Check the price and the stock before you come.',0,1,4);
/*!40000 ALTER TABLE `site_pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `medicine_id` int(10) unsigned NOT NULL,
  `batch_id` int(10) unsigned NOT NULL,
  `type` enum('in','out','sale','adjustment') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `balance_after` int(10) unsigned NOT NULL,
  `unit_cost` decimal(12,2) DEFAULT NULL,
  `supplier_id` int(10) unsigned DEFAULT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `reference` varchar(80) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_date` (`created_at`),
  KEY `medicine_id` (`medicine_id`),
  KEY `batch_id` (`batch_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`),
  CONSTRAINT `stock_movements_ibfk_3` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_ibfk_4` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (1,1,1,'in',10,10,9.00,NULL,'Entered on the medicine form','',1,'2026-12-28 06:11:30'),(2,1,1,'sale',-1,9,NULL,NULL,'Sold','INV-20261228-00001',1,'2026-12-28 06:13:18'),(3,2,2,'in',25,25,12.00,NULL,'Entered on the medicine form','',1,'2026-12-28 06:16:38'),(4,1,1,'sale',-1,8,NULL,NULL,'Sold','INV-20261228-00002',1,'2026-12-28 06:19:00'),(5,2,2,'sale',-2,23,NULL,NULL,'Sold','INV-20261228-00002',1,'2026-12-28 06:19:00'),(6,2,2,'sale',-1,22,NULL,NULL,'Sold','INV-20261228-00003',2,'2026-12-28 06:23:22'),(7,2,2,'sale',-3,19,NULL,NULL,'Sold','INV-20261229-00004',1,'2026-12-29 20:05:22');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `company` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `email` varchar(190) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_permissions` (
  `user_id` int(10) unsigned NOT NULL,
  `permission_key` varchar(50) NOT NULL,
  PRIMARY KEY (`user_id`,`permission_key`),
  CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_permissions` WRITE;
/*!40000 ALTER TABLE `user_permissions` DISABLE KEYS */;
INSERT INTO `user_permissions` VALUES (2,'access_pos'),(2,'create_sales'),(2,'enter_lab_results'),(2,'print_receipts');
/*!40000 ALTER TABLE `user_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) NOT NULL DEFAULT '',
  `last_name` varchar(110) NOT NULL DEFAULT '',
  `full_name` varchar(120) NOT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `username` varchar(80) NOT NULL,
  `phone` varchar(30) NOT NULL DEFAULT '',
  `picture` varchar(60) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `position` varchar(80) NOT NULL DEFAULT '',
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `pending_approval` tinyint(1) NOT NULL DEFAULT 0,
  `password_reset_requested_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Zaki','','Zaki',NULL,'user1@example.com','admin','',NULL,'$2y$10$1C6nyl0wortf9n9ma.hcjOIj1ETJCyOFQk5Y.7yn4pZcEk.XJrBzu','Administrator',1,'active',0,NULL,'2026-12-30 17:09:03','2026-12-27 16:10:45',NULL),(2,'Demo','Cashier','Demo Cashier',NULL,'user2@example.com','cashier','',NULL,'$2y$10$1C6nyl0wortf9n9ma.hcjOIj1ETJCyOFQk5Y.7yn4pZcEk.XJrBzu','Cashier',0,'active',0,NULL,'2026-12-28 06:22:45','2026-12-28 06:22:14',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

