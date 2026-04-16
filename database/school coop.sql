-- MySQL dump 10.13  Distrib 8.0.40, for Win64 (x86_64)
--
-- Host: localhost    Database: school_coop
-- ------------------------------------------------------
-- Server version	8.0.40

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text,
  `image_path` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_quantity` int NOT NULL DEFAULT '0',
  `low_stock_threshold` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_code` (`product_code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'P001','Notebook A4','Standard A4 size notebook, 80 pages','assets/images/products/product_69683e9d1a8089.94963407.jpg',3.50,100,20,1,'2026-01-15 09:09:18','2026-01-15 09:10:53'),(2,'P002','Pen Blue','Blue ballpoint pen','assets/images/products/product_69683ebaacca15.38380618.jpg',1.20,200,30,1,'2026-01-15 09:09:18','2026-01-15 09:11:22'),(3,'P003','Pencil 2B','2B graphite pencil','assets/images/products/product_69683ed7eebde3.84763236.jpg',0.80,150,25,1,'2026-01-15 09:09:18','2026-01-15 09:11:51'),(4,'P004','Eraser','White rubber eraser','assets/images/products/product_69683e784fa2b5.35407058.jpg',0.50,79,15,1,'2026-01-15 09:09:18','2026-01-15 09:10:16'),(5,'P005','Ruler 30cm','30cm plastic ruler','assets/images/products/product_69683ef2c04878.17839309.jpg',2.00,60,10,1,'2026-01-15 09:09:18','2026-01-15 09:12:18'),(6,'P006','Calculator Basic','Basic scientific calculator','assets/images/products/product_69683e562d8177.78579651.jpg',15.00,23,5,1,'2026-01-15 09:09:18','2026-01-15 09:09:42'),(7,'P007','Water Bottle','500ml plastic water bottle','assets/images/products/product_69683fec94b8c6.47242898.jpg',5.50,40,8,1,'2026-01-15 09:09:18','2026-01-15 09:16:28'),(8,'P008','Snack Bar','Chocolate snack bar','assets/images/products/product_69683f81b90751.51201107.jpg',2.50,120,20,1,'2026-01-15 09:09:18','2026-01-15 09:14:41');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sale_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_sale_items_sale` (`sale_id`),
  KEY `fk_sale_items_product` (`product_id`),
  CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (1,1,6,1,15.00,15.00),(2,2,6,1,15.00,15.00),(3,3,4,1,0.50,0.50);
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(50) NOT NULL,
  `sold_at` datetime NOT NULL,
  `cashier_id` int NOT NULL,
  `student_id` int DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','transfer') NOT NULL DEFAULT 'cash',
  `received_amount` decimal(10,2) NOT NULL,
  `change_amount` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `fk_sales_cashier` (`cashier_id`),
  KEY `fk_sales_student` (`student_id`),
  CONSTRAINT `fk_sales_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_sales_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,'INV20260119030309','2026-01-19 10:03:09',3,NULL,15.00,'cash',15.00,0.00),(2,'INV20260119030358','2026-01-19 10:03:58',3,NULL,15.00,'cash',15.00,0.00),(3,'INV20260119030443','2026-01-19 10:04:43',1,NULL,0.50,'cash',0.50,0.00);
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `students`
--

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (1,'S001','Ahmad bin Ali','2K1','2026-01-15 09:09:18','2026-01-15 09:09:18'),(2,'S002','Siti Nurhaliza','2K1','2026-01-15 09:09:18','2026-01-15 09:09:18'),(3,'S003','Muhammad Hafiz','2K2','2026-01-15 09:09:18','2026-01-15 09:09:18'),(4,'S004','Nurul Aina','2K2','2026-01-15 09:09:18','2026-01-15 09:09:18'),(5,'S005','Lee Wei Ming','2K3','2026-01-15 09:09:18','2026-01-15 09:09:18');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','teacher','student') NOT NULL DEFAULT 'teacher',
  `is_protected` tinyint(1) NOT NULL DEFAULT '0',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$6uOOGyL7nM/xEc9vv1XBAOHsxHkmYKD4GIPMpu4/QgHnogixQ9Fvu','Permanent Administrator','admin',1,'2026-01-19 10:04:15','2026-01-15 09:09:18','2026-01-15 09:28:53'),(2,'teacher1','$2y$10$6uOOGyL7nM/xEc9vv1XBAOHsxHkmYKD4GIPMpu4/QgHnogixQ9Fvu','Sample Teacher','teacher',0,'2026-01-19 10:01:00','2026-01-15 09:09:18','2026-01-15 09:28:53'),(3,'Tan Li Hong','$2y$10$w9YIC2XqIcp1IFJEy7abq.BStVY/6NN9c4F.Pmrx8w.6P8ntbIqjW',NULL,'student',0,'2026-01-19 10:04:05','2026-01-15 09:23:55','2026-01-15 09:23:55');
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

-- Dump completed on 2026-01-19 10:08:29
