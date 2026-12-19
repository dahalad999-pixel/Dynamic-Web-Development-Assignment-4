-- Lume import: creates/selects lume_db. Original export is preserved.
-- Run once into an empty database; existing tables are never dropped.
CREATE DATABASE IF NOT EXISTS `lume_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `lume_db`;

-- XAMPP-Lite 8.5.5
-- https://xampplite.sf.net/
-- ----------------------------------------------------------------
-- Server version: 11.4.10-MariaDB-log
-- Date: Sun, 29 Nov 2026 07:47:04 +0100

-- MySQL compatibility and import directives (DO NOT REMOVE)
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 COLLATE utf8mb4_general_ci */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Table `customers` ==============================================
-- Table `customers` ==============================================
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(254) NOT NULL,
  `address` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `terms_accepted_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
--
INSERT INTO `customers` (`id`, `full_name`, `phone`, `email`, `address`, `password_hash`, `terms_accepted_at`, `created_at`) VALUES
  (2,	'Prashant Dahal',	'981-5909170',	'pras.dahal70@gmail.com',	'Jhapa, Nepal',	'$2y$12$A55i.gVz4HAZzE2qZxmXT.jhbLBZx3OCxN6epzz.Tlab17vhntPN2',	'2026-11-29 11:06:54',	'2026-11-29 11:06:54'),
  (4,	'Gajendra Mahato',	'11111111111',	'test@t3est.com',	'Barahathawaugu',	'$2y$12$W4XRMmP6BdFidr9CygeN5evS6Mpg5szZvKm2yw32o1T5bb.DEgTvO',	'2026-11-29 11:10:33',	'2026-11-29 11:10:33');


-- Table `admins` =================================================
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `terms_accepted_at` datetime DEFAULT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
--
INSERT INTO `admins` (`id`, `username`, `password_hash`, `email`, `full_name`, `phone`, `address`, `terms_accepted_at`, `status`) VALUES
  (1,	'admin',	'$2y$12$868r43Oiq/.crvJdVC60SOayfEQJW7QcWw3BodKa7KsaSHqtIdefq',	NULL,	NULL,	NULL,	NULL,	NULL,	'active'),
  (6,	'shreesti@gmail.com',	'$2y$12$D25uk/ZZgQC.FkP.GqlTreQihzrgSBQtjxUIwKyWoqT.wGK8Dm18W',	'shreesti@gmail.com',	'Shreesti Chaulagain',	'981-5909170',	'Kausaltar',	'2026-11-29 11:35:25',	'active');


-- Table `products` ===============================================
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category` varchar(60) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `sizes` varchar(100) NOT NULL DEFAULT '',
  `colors` varchar(200) NOT NULL DEFAULT '',
  `image` varchar(255) DEFAULT NULL,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(10) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
--
INSERT INTO `products` (`id`, `name`, `category`, `description`, `price`, `sale_price`, `stock`, `sizes`, `colors`, `image`, `featured`, `status`, `created_at`, `updated_at`) VALUES
  (13,	'Casual pant',	'Bottoms',	'High-waisted trousers with front pleats and a fluid drape. Side pockets and a hidden zip.',	2300.00,	1700.00,	8,	'M,L',	'Grey,Black,White',	'import_d66057b53c1500605e2b.jpg',	1,	'active',	'2026-11-27 10:45:08',	'2026-11-28 09:45:45'),
  (14,	'Blazer | White',	'Outerwear',	'A premium quality blazer for women styling.',	4999.00,	3499.00,	10,	'M,L,XL',	'White,Brown,Red,Navy Blue',	'import_7e3b363d877acc54cfa8.jpg',	1,	'active',	'2026-11-28 09:45:20',	'2026-11-28 09:45:20'),
  (15,	'Leather Crop Jacket',	'Outerwear',	'A premium quality leather designed jacket for womens.',	3550.00,	NULL,	20,	'S,M,L',	'Black',	'import_62b63d0a69d023727429.jpg',	0,	'active',	'2026-11-28 09:49:07',	'2026-11-28 09:49:22'),
  (16,	'Leopard Bag',	'Accessories',	'Leopard skin designed handy bag with much space as you want',	1800.00,	NULL,	5,	'One Size',	'',	'import_83ddfb3b75bacf4fb48d.jpg',	0,	'active',	'2026-11-28 09:51:50',	'2026-11-28 09:52:04'),
  (17,	'DANNILO Retro Diamond Shape Sunglasses',	'Accessories',	'A premium quality sunglasses in diamond shape for both male and female',	2000.00,	1500.00,	30,	'One Size',	'',	'import_acbe82229d704e4b1530.jpg',	1,	'active',	'2026-11-28 09:54:46',	'2026-11-28 09:54:46'),
  (18,	'Polka Dot Tops',	'Tops',	'White polka dot tops for any size',	1200.00,	600.00,	10,	'XS,S,M,L,XL,XXL',	'White',	'import_a594ed1d4bcc541fc727.jpg',	1,	'active',	'2026-11-28 10:02:30',	'2026-11-28 10:02:30'),
  (19,	'Maroon Top',	'Tops',	'Shoulder less tops for women with a golden knot',	1800.00,	1500.00,	25,	'One Size',	'Maroon',	'import_bad99f367fd25a600622.jpg',	1,	'active',	'2026-11-28 10:06:51',	'2026-11-28 10:06:51'),
  (20,	'Trousers | Winter',	'Bottoms',	'Woolen trousers for women with premium fabric and warm fur in it',	2200.00,	NULL,	40,	'S,L,XL',	'Grey',	'import_b0de40615a2775418b48.jpg',	0,	'active',	'2026-11-28 10:10:03',	'2026-11-28 10:10:03'),
  (21,	'Black kurthi',	'Kurtas',	'Premium quality handmade kurthi for women with white design in it.',	2499.00,	1499.00,	10,	'S,M,L,XL',	'Black',	'import_570b291db9d3d840ee76.jpg',	1,	'active',	'2026-11-28 10:13:35',	'2026-11-28 10:13:35'),
  (22,	'White Kurthi',	'Kurtas',	'Cotton white handmade kurthi with wine fine design',	1200.00,	NULL,	15,	'S,M,L',	'White',	'import_061ce1ebaadb65211091.jpg',	0,	'active',	'2026-11-28 10:14:56',	'2026-11-28 10:14:56'),
  (23,	'One piece',	'Dresses',	'White one piece with flower design',	2800.00,	1800.00,	12,	'S,M,L,XL',	'white',	'import_8ddcf79a79eb9fee7b47.jpg',	1,	'active',	'2026-11-28 10:17:54',	'2026-11-28 10:17:54');


-- Table `orders` =================================================
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(255) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `created_at` datetime NOT NULL,
  `buyer_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_orders_buyer_id` (`buyer_id`),
  CONSTRAINT `fk_orders_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
--
INSERT INTO `orders` (`id`, `customer_name`, `phone`, `address`, `total`, `status`, `created_at`, `buyer_id`) VALUES
  (2,	'Gajju',	'980000000',	'Lokanthali',	3600.00,	'delivered',	'2026-11-29 10:42:19',	NULL);


-- Table `order_items` ============================================
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `size` varchar(20) NOT NULL DEFAULT '',
  `color` varchar(40) NOT NULL DEFAULT '',
  `qty` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
--
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `size`, `color`, `qty`, `unit_price`) VALUES
  (2,	2,	21,	'Black Kurti',	'M',	'Black',	3,	1200.00);



/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

-- Dump completed on: Sun, 29 Nov 2026 07:47:06 +0100
