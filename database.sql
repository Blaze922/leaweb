
-- Host: supabase
-- Generation Time: Mar 16, 2026 at 09:47 PM
-- Server version: 11.4.10-MariaDB

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41383484_main`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `user` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `action`, `user`, `ip_address`, `created_at`) VALUES
(1, 'Added Product: testing enge', 'admin1', '41.98.166.60', '2026-03-16 06:53:11'),
(2, 'Deleted Product: testing enge', 'admin1', '41.98.166.60', '2026-03-16 06:53:20'),
(3, 'Added Promo Code: TESS', 'admin1', '41.98.166.60', '2026-03-16 06:56:30'),
(4, 'Added Vendor: s.sitayeb@etu.univ-mascara.dz', 'admin1', '41.98.166.60', '2026-03-16 06:56:53'),
(5, 'Failed Vendor Login Attempt', 's.sitayeb@etu.univ-mascara.dz', '41.98.166.60', '2026-03-16 06:57:35'),
(6, 'Added Vendor: s.sitayeb@etu.univ-mascara.dza', 'admin1', '41.98.166.60', '2026-03-16 06:58:12'),
(7, 'Added Vendor: s.sitayebb@etu.univ-mascara.dz', 'admin1', '41.98.166.60', '2026-03-16 06:59:37'),
(8, 'Added Vendor: mail@mail.com', 'admin1', '41.98.166.60', '2026-03-16 07:22:49'),
(9, 'Vendor Login', 'mail@mail.com', '41.98.166.60', '2026-03-16 07:40:12'),
(10, 'Vendor Confirmed Order: #11', 'mail@mail.com', '41.98.166.60', '2026-03-16 07:40:59'),
(11, 'Vendor Confirmed Order: #10', 'mail@mail.com', '41.98.166.60', '2026-03-16 07:41:03'),
(12, 'Failed to Add Service: Unknown column \'locations\' in \'INSERT INTO\'', 'admin1', '41.98.166.60', '2026-03-16 07:41:48'),
(13, 'Added Service: testing eng', 'admin1', '41.98.166.60', '2026-03-16 07:48:50'),
(14, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-16 22:22:04'),
(15, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-16 22:22:17'),
(16, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-16 22:22:27'),
(17, 'Vendor Login', 'mail@mail.com', '41.99.26.121', '2026-03-16 22:22:49'),
(18, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-16 22:39:27'),
(19, 'Failed Admin Login Attempt', 'mail@mail.com', '41.99.26.121', '2026-03-16 22:40:10'),
(20, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-16 22:46:37'),
(21, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-17 00:45:20'),
(22, 'Failed Admin Login Attempt', 'admin1', '41.99.26.121', '2026-03-17 00:46:04');

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(200) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `email`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'admin1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin1@leaproducts.com', 1, '2026-03-16 06:46:22', NULL),
(2, 'admin2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin2@leaproducts.com', 1, '2026-03-16 06:46:22', NULL),
(3, 'admin3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin3@leaproducts.com', 1, '2026-03-16 06:46:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `name_fr` varchar(100) NOT NULL,
  `name_ar` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name_en`, `name_fr`, `name_ar`, `created_at`) VALUES
(1, 'Engine Additives', 'Additifs Moteur', 'مضافات المحرك', '2026-03-14 16:47:03'),
(2, 'Injection Cleaners', 'Nettoyants injection', 'منظفات الحقن', '2026-03-14 16:47:03'),
(3, 'Engine Cleaners', 'Nettoyants moteur', 'منظفات المحرك', '2026-03-14 16:47:03'),
(4, 'Fuel Additives', 'Additifs Carburant', 'مضافات الوقود', '2026-03-14 16:47:03'),
(5, 'Intake/EGR/Turbo Cleaners', 'Nettoyants admission/EGR/Turbo', 'منظفات السحب/EGR/التوربو', '2026-03-14 16:47:03'),
(6, 'FAP/DPF Cleaners', 'Nettoyants FAP/DPF', 'منظفات FAP/DPF', '2026-03-14 16:47:03'),
(7, 'Cooling System', 'Circuit Refroidissement', 'دائرة التبريد', '2026-03-14 16:47:03'),
(8, 'Transmission', 'Boite de Vitesse', 'علبة السرعة', '2026-03-14 16:47:03'),
(9, 'Brake Cleaners', 'Nettoyants Freins', 'منظفات الفرامل', '2026-03-14 16:47:03'),
(10, 'Maintenance Packs', 'Pack Entretiens', 'باقات الصيانة', '2026-03-14 16:47:03'),
(11, 'Other', 'Autre', 'أخرى', '2026-03-14 16:47:03'),
(13, 'Oil Change', 'Vidange', 'تغيير الزيت', '2026-03-15 08:15:35'),
(14, 'Engine Diagnostics', 'Diagnostic Moteur', 'تشخيص المحرك', '2026-03-15 08:15:35'),
(15, 'Brake Service', 'Service Freins', 'خدمة الفرامل', '2026-03-15 08:15:35'),
(16, 'AC Repair', 'Réparation AC', 'إصلاح المكيف', '2026-03-15 08:15:35'),
(17, 'Full Maintenance', 'Entretien Complet', 'صيانة كاملة', '2026-03-15 08:15:35');

-- --------------------------------------------------------

--
-- Table structure for table `delivery_settings`
--

CREATE TABLE `delivery_settings` (
  `id` int(11) NOT NULL,
  `delivery_type` varchar(20) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `delivery_settings`
--

INSERT INTO `delivery_settings` (`id`, `delivery_type`, `price`, `is_active`, `updated_at`) VALUES
(1, 'home', '700.00', 1, '2026-03-15 01:40:30'),
(2, 'desk', '400.00', 1, '2026-03-15 01:40:30');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_address` text NOT NULL,
  `wilaya` varchar(100) DEFAULT NULL,
  `delivery_type` varchar(20) NOT NULL DEFAULT 'home',
  `product_names` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `customer_name`, `customer_phone`, `customer_address`, `wilaya`, `delivery_type`, `product_names`, `products`, `subtotal`, `delivery_cost`, `promo_code`, `discount_amount`, `final_total`, `total_amount`, `status`, `confirmed_at`, `confirmed_by`, `created_at`) VALUES
(1, 'ORD-20260314-2489', 'MOSTEFA SI TAYEB', '0558889009', 'Résidence Mansouri Mohamed\r\nBloc 6, Appartement 126, 100 LPA\r\nMascara 29000, Algeria, 29 - Mascara, Algeria', '29 - Mascara', 'home', '[\"MSW msw 30 20\\\" jante alu noir (x1)\"]', '[{\"id\":\"2\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":1}]', '50000.00', '700.00', '0', '10000.00', '40000.00', '40700.00', 'confirmed', '2026-03-14 17:36:57', 'admin1', '2026-03-14 17:33:59'),
(2, 'ORD-20260314-6676', 'MOSTEFA SI TAYEB', '0558889009', 'Résidence Mansouri Mohamed\r\nBloc 6, Appartement 126, 100 LPA\r\nMascara 29000, Algeria, 26 - Médéa, Algeria', '26 - Médéa', 'desk', '[\"MSW msw 30 20\\\" jante alu noir (x1)\",\"MSW msw 30 20\\\" jante alu noir (x1)\",\"MSW msw 30 20\\\" jante alu noir (x1)\"]', '[{\"id\":\"1\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":1},{\"id\":\"2\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":1},{\"id\":\"3\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":1}]', '150000.00', '400.00', '0', '30000.00', '120000.00', '120400.00', 'confirmed', '2026-03-14 17:36:34', 'admin1', '2026-03-14 17:34:29'),
(3, 'ORD-20260314-0615', 'Blaze', '0551675483', 'Jchdnshhzh, 21 - Skikda, Algeria', '21 - Skikda', 'home', '[\"MSW msw 30 20\\\" jante alu noir (x1)\"]', '[{\"id\":\"2\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":1}]', '50000.00', '700.00', '0', '10000.00', '40000.00', '40700.00', 'unconfirmed', NULL, NULL, '2026-03-14 17:42:10'),
(4, 'ORD-20260314-7241', 'Jdjxhs', '51972818', 'Dhcywbwb, 06 - Béjaïa, Algeria', '06 - Béjaïa', 'desk', '[\"MSW msw 30 20\\\" jante alu noir (x2)\",\"MSW msw 30 20\\\" jante alu noir (x1)\"]', '[{\"id\":\"1\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":2},{\"id\":\"2\",\"name\":\"MSW msw 30 20\\\" jante alu noir\",\"price\":\"50000.00\",\"quantity\":1}]', '150000.00', '400.00', '0', '30000.00', '120000.00', '120400.00', 'unconfirmed', NULL, NULL, '2026-03-14 17:42:31'),
(5, 'ORD-20260314-5092', 'Sidahmed SI TAYEB', '095-03859832', '23 Kourchi Dahou st, Mamounia, Mascara, 12 - Tébessa, Algeria', '12 - Tébessa', 'home', '[\"testing engt (x1)\"]', '[{\"id\":\"16\",\"name\":\"testing engt\",\"price\":999,\"quantity\":1}]', '999.00', '700.00', '0', '0.00', '999.00', '1699.00', 'unconfirmed', NULL, NULL, '2026-03-15 01:28:32'),
(6, 'ORD-20260314-9534', 'Sidahmed SI TAYEB', '095-03859832', '23 Kourchi Dahou st, Mamounia, Mascara, 13 - Tlemcen, Algeria', '13 - Tlemcen', 'desk', '[\"testing engt (x2)\"]', '[{\"id\":\"16\",\"name\":\"testing engt\",\"price\":999,\"quantity\":2}]', '1998.00', '400.00', '0', '399.60', '1598.40', '1998.40', 'unconfirmed', NULL, NULL, '2026-03-15 01:30:28'),
(7, 'ORD-20260314-4962', 'Sidahmed SI TAYEB', '066834986', '23 Kourchi Dahou st, Mamounia, Mascara, 10 - Bouira, Algeria', '10 - Bouira', 'home', '[\"ab (x1)\"]', '[{\"id\":\"17\",\"name\":\"ab\",\"price\":9000,\"quantity\":1}]', '9000.00', '700.00', '0', '0.00', '9000.00', '9700.00', 'unconfirmed', NULL, NULL, '2026-03-15 02:02:47'),
(8, 'ORD-20260314-0269', 'Sidahmed SI TAYEB', '090889', '23 Kourchi Dahou st, Mamounia, Mascara, 09 - Blida, Algeria', '09 - Blida', 'desk', '[\"testtt (x1)\",\"tess (x1)\",\"testing frr (x1)\"]', '[{\"id\":\"11\",\"name\":\"testtt\",\"price\":5000,\"quantity\":1},{\"id\":\"12\",\"name\":\"tess\",\"price\":10,\"quantity\":1},{\"id\":\"13\",\"name\":\"testing frr\",\"price\":999,\"quantity\":1}]', '6009.00', '400.00', '0', '1201.80', '4807.20', '5207.20', 'unconfirmed', NULL, NULL, '2026-03-15 02:05:20'),
(9, 'ORD-20260315-8331', 'Sidahmed SI TAYEB', '9654325', '23 Kourchi Dahou st, Mamounia, Mascara, 17 - Djelfa, Algeria', '17 - Djelfa', 'home', '[\"Valeo TG15C053 (12V 150A) (x1)\"]', '[{\"id\":\"28\",\"name\":\"Valeo TG15C053 (12V 150A)\",\"price\":40000,\"quantity\":1}]', '40000.00', '700.00', '0', '8000.00', '32000.00', '32700.00', 'unconfirmed', NULL, NULL, '2026-03-15 04:48:47'),
(10, 'ORD-20260315-4574', 'Sidahmed SI TAYEB', '45756874', '23 Kourchi Dahou st, Mamounia, Mascara, 16 - Alger, Algeria', '16 - Alger', 'desk', '[\"NTK (NGK) OZ454 (Upstream) (x1)\",\"Valeo TG15C053 (12V 150A) (x1)\",\"Gates T430 (Kit for various engines) (x1)\"]', '[{\"id\":\"27\",\"name\":\"NTK (NGK) OZ454 (Upstream)\",\"price\":7000,\"quantity\":1},{\"id\":\"28\",\"name\":\"Valeo TG15C053 (12V 150A)\",\"price\":40000,\"quantity\":1},{\"id\":\"29\",\"name\":\"Gates T430 (Kit for various engines)\",\"price\":500,\"quantity\":1}]', '47500.00', '400.00', '0', '9500.00', '38000.00', '38400.00', 'confirmed', '2026-03-16 07:41:03', 'mail@mail.com', '2026-03-15 04:49:39'),
(11, 'ORD-20260315-6246', 'Blaze', '0551675483', 'Address, 32 - El Bayadh, Algeria', '32 - El Bayadh', 'desk', '[\"NTK (NGK) OZ454 (Upstream) (x1)\",\"Valeo TG15C053 (12V 150A) (x1)\",\"Gates T430 (Kit for various engines) (x1)\"]', '[{\"id\":\"27\",\"name\":\"NTK (NGK) OZ454 (Upstream)\",\"price\":7000,\"quantity\":1},{\"id\":\"28\",\"name\":\"Valeo TG15C053 (12V 150A)\",\"price\":40000,\"quantity\":1},{\"id\":\"29\",\"name\":\"Gates T430 (Kit for various engines)\",\"price\":500,\"quantity\":1}]', '47500.00', '400.00', '0', '0.00', '47500.00', '47900.00', 'confirmed', '2026-03-16 07:40:59', 'mail@mail.com', '2026-03-16 03:05:52'),
(12, 'ORD-20260316-2741', 'Sidahmed SI TAYEB', '090889', '23 Kourchi Dahou st, Mamounia, Mascara, 13 - Tlemcen, Algeria', '13 - Tlemcen', 'desk', '[\"Gates T430 (Kit for various engines) (x1)\"]', '[{\"id\":\"29\",\"name\":\"Gates T430 (Kit for various engines)\",\"price\":500,\"quantity\":1}]', '500.00', '400.00', '0', '0.00', '500.00', '900.00', 'unconfirmed', NULL, NULL, '2026-03-16 16:05:01'),
(13, 'ORD-20260316-2682', 'Sidahmed SI TAYEB', '0976735', '23 Kourchi Dahou st, Mamounia, Mascara, 22 - Sidi Bel Abbès, Algeria', '22 - Sidi Bel Abbès', 'home', '[\"testing eng (x1)\"]', '[{\"id\":\"30\",\"name\":\"testing eng\",\"price\":999,\"quantity\":1}]', '999.00', '700.00', '0', '0.00', '999.00', '1699.00', 'unconfirmed', NULL, NULL, '2026-03-16 16:17:36'),
(14, 'ORD-20260316-3389', 'Sidahmed SI TAYEB', '345326', '23 Kourchi Dahou st, Mamounia, Mascara, 09 - Blida, Algeria', '09 - Blida', 'desk', '[\"K&N Performance 33-2031 (Fits Ford F-150) (x1)\",\"Valeo TG15C053 (12V 150A) (x2)\",\"Gates T430 (Kit for various engines) (x6)\",\"testing eng (x1)\"]', '[{\"id\":\"24\",\"name\":\"K&N Performance 33-2031 (Fits Ford F-150)\",\"price\":2500,\"quantity\":1},{\"id\":\"28\",\"name\":\"Valeo TG15C053 (12V 150A)\",\"price\":40000,\"quantity\":2},{\"id\":\"29\",\"name\":\"Gates T430 (Kit for various engines)\",\"price\":500,\"quantity\":6},{\"id\":\"30\",\"name\":\"testing eng\",\"price\":999,\"quantity\":1}]', '86499.00', '400.00', '0', '17299.80', '69199.20', '69599.20', 'unconfirmed', NULL, NULL, '2026-03-16 17:13:52'),
(15, 'ORD-20260316-4894', 'Sidahmed SI TAYEB', '43254326', '23 Kourchi Dahou st, Mamounia, Mascara, 11 - Tamanrasset, Algeria', '11 - Tamanrasset', 'desk', '[\"Gates T430 (Kit for various engines) (x1)\"]', '[{\"id\":\"29\",\"name\":\"Gates T430 (Kit for various engines)\",\"price\":500,\"quantity\":1}]', '500.00', '400.00', '0', '0.00', '500.00', '900.00', 'unconfirmed', NULL, NULL, '2026-03-16 17:39:29'),
(16, 'ORD-20260316-8184', 'Product LEA', '0551675483', 'alger, 12 - Tébessa, Algeria', '12 - Tébessa', 'desk', '[\"Gates T430 (Kit for various engines) (x2)\"]', '[{\"id\":\"29\",\"name\":\"Gates T430 (Kit for various engines)\",\"price\":500,\"quantity\":2}]', '1000.00', '400.00', '0', '0.00', '1000.00', '1400.00', 'unconfirmed', NULL, NULL, '2026-03-17 01:22:33');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name_en` varchar(200) NOT NULL,
  `name_fr` varchar(200) DEFAULT NULL,
  `name_ar` varchar(200) DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `category_id` int(11) NOT NULL,
  `main_image_url` varchar(500) NOT NULL,
  `images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name_en`, `name_fr`, `name_ar`, `description_en`, `price`, `category_id`, `main_image_url`, `images`, `stock_quantity`, `discount_percent`, `discount_quantity`, `discount_price`, `rating`, `is_active`, `created_at`, `updated_at`) VALUES
(19, 'suspension and steering components', 'composants de suspension et de direction', 'مكونات التعليق والاتجاه', 'مكونات التعليق والاتجاه', '20000.00', 1, 'uploads/products/main_1773547486_69b62fdeeb2b0.webp', '[\"uploads/products/main_1773547486_69b62fdeeb2b0.webp\",\"uploads/products/img_1773547486_69b62fdeeb536_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:04:47', '2026-03-15 04:04:47'),
(20, 'NGK Laser Iridium LFR5A-11 (Stock #4996)', 'Bougie d\'allumage NGK Laser Iridium LFR5A-11', 'شمعة إشعار NGK ليزر إيريديوم LFR5A-11', 'شمعة إشعار NGK ليزر إيريديوم LFR5A-11', '50000.00', 4, 'uploads/products/main_1773547725_69b630cd48b18.jpeg', '[\"uploads/products/main_1773547725_69b630cd48b18.jpeg\",\"uploads/products/img_1773547725_69b630cd48beb_0.jpeg\"]', 50, 0, 5, '40000.00', '0.0', 1, '2026-03-15 04:08:45', '2026-03-15 04:08:45'),
(21, 'Toyota OEM Front Pad 04465-WAA02', 'Plaquettes de frein avant Toyota OEM 04465-WAA02', 'تيل فرامل أمامي تويوتا أصلي 04465-WAA02', 'تيل فرامل أمامي تويوتا أصلي 04465-WAA02', '90000.00', 8, 'uploads/products/main_1773547783_69b63107992d1.jpeg', '[\"uploads/products/main_1773547783_69b63107992d1.jpeg\",\"uploads/products/img_1773547783_69b6310799650_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:09:43', '2026-03-15 04:09:43'),
(22, 'BCI Group 34M (e.g., 12V 800 CCA)', 'Batterie Groupe BCI 34M (ex: 12V 800 A)', 'بطارية سيارة مجموعة BCI 34M (مثال: 12 فولت 800 أمبير)', 'بطارية سيارة مجموعة BCI 34M (مثال: 12 فولت 800 أمبير)', '10000.00', 3, 'uploads/products/main_1773547856_69b63150537b3.jpeg', '[\"uploads/products/main_1773547856_69b63150537b3.jpeg\",\"uploads/products/img_1773547856_69b6315053905_0.jpeg\"]', 50, 0, 15, '5000.00', '0.0', 1, '2026-03-15 04:10:56', '2026-03-15 04:10:56'),
(23, 'Bosch 3330 (Fits many VW/Audi)', 'Filtre à huile Bosch 3330', 'فلتر زيت بوش 3330', 'فلتر زيت بوش 3330', '5000.00', 10, 'uploads/products/main_1773547916_69b6318ce187e.jpeg', '[\"uploads/products/main_1773547916_69b6318ce187e.jpeg\",\"uploads/products/img_1773547916_69b6318ce1955_0.jpeg\"]', 10, 0, 2, '4750.00', '0.0', 1, '2026-03-15 04:11:57', '2026-03-15 04:11:57'),
(24, 'K&N Performance 33-2031 (Fits Ford F-150)', 'Filtre à air K&N Performance 33-2031', 'فلتر هواء K&N للأداء العالي 33-2031', 'فلتر هواء K&N للأداء العالي 33-2031', '2500.00', 6, 'uploads/products/main_1773547966_69b631bed165c.jpeg', '[\"uploads/products/main_1773547966_69b631bed165c.jpeg\",\"uploads/products/img_1773547966_69b631bed173f_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:12:46', '2026-03-15 04:12:46'),
(25, 'Bosch Aerotwin AR24U (24 inch)', 'Balai d\'essuie-glace Bosch Aerotwin AR24U', 'شفرة مساحات بوش أيرو توين AR24U (24 بوصة)', 'شفرة مساحات بوش أيرو توين AR24U (24 بوصة)', '1000.00', 10, 'uploads/products/main_1773548016_69b631f095f39.jpeg', '[\"uploads/products/main_1773548016_69b631f095f39.jpeg\",\"uploads/products/img_1773548016_69b631f096020_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:13:36', '2026-03-15 04:13:36'),
(26, 'Denso 953-2003 (Common for Toyota/Lexus)', 'Pompe à carburant Denso 953-2003', 'مضخة وقود دينسو 953-2003', 'مضخة وقود دينسو 953-2003', '50000.00', 1, 'uploads/products/main_1773548070_69b632267d6d5.jpeg', '[\"uploads/products/main_1773548070_69b632267d6d5.jpeg\",\"uploads/products/img_1773548070_69b632267d7b8_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:14:30', '2026-03-15 04:14:30'),
(27, 'NTK (NGK) OZ454 (Upstream)', 'Capteur d\'oxygène NTK (NGK) OZ454 (Amont)', 'حساس الأكسجين NTK (NGK) OZ454 (علوي)', 'حساس الأكسجين NTK (NGK) OZ454 (علوي)', '7000.00', 4, 'uploads/products/main_1773548118_69b632564bfb7.jpeg', '[\"uploads/products/main_1773548118_69b632564bfb7.jpeg\",\"uploads/products/img_1773548118_69b632564c0ca_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:15:18', '2026-03-15 04:15:18'),
(28, 'Valeo TG15C053 (12V 150A)', 'Alternateur Valeo TG15C053 (12V 150A)', 'مولد كهرباء (ديلنامو) فاليو TG15C053 (12 فولت 150 أمبير)', 'مولد كهرباء (ديلنامو) فاليو TG15C053 (12 فولت 150 أمبير)', '40000.00', 4, 'uploads/products/main_1773548163_69b63283311ab.jpeg', '[\"uploads/products/main_1773548163_69b63283311ab.jpeg\",\"uploads/products/img_1773548163_69b632833129c_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:16:03', '2026-03-15 04:16:03'),
(29, 'Gates T430 (Kit for various engines)', 'Courroie de distribution Gates T430', 'سير توقيت جيتس T430', 'سير توقيت جيتس T430', '500.00', 3, 'uploads/products/main_1773548210_69b632b27b479.jpeg', '[\"uploads/products/main_1773548210_69b632b27b479.jpeg\",\"uploads/products/img_1773548210_69b632b27b56b_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 04:16:50', '2026-03-15 04:16:50'),
(30, 'testing eng', 'testing fr', 'testing ar', 'test', '999.00', 11, 'uploads/products/main_1773613906_69b733529fb2c.jpeg', '[\"uploads/products/main_1773613906_69b733529fb2c.jpeg\",\"uploads/products/img_1773613906_69b733529fc0a_0.jpeg\"]', 100, 0, 5, '0.00', '0.0', 1, '2026-03-15 22:31:46', '2026-03-15 22:31:46');

-- --------------------------------------------------------

--
-- Table structure for table `promo_codes`
--

CREATE TABLE `promo_codes` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_percent` int(11) NOT NULL,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_uses` int(11) DEFAULT NULL,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `created_by` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promo_codes`
--

INSERT INTO `promo_codes` (`id`, `code`, `discount_percent`, `min_order_amount`, `max_uses`, `used_count`, `expires_at`, `is_active`, `created_at`, `created_by`) VALUES
(1, 'WELCOME10', 10, '5000.00', 100, 0, '2025-12-31 23:59:59', 1, '2026-03-14 16:47:03', 'admin1'),
(2, 'SUMMER20', 20, '10000.00', 50, 0, '2025-08-31 23:59:59', 1, '2026-03-14 16:47:03', 'admin1'),
(3, 'FLASH30', 30, '15000.00', 20, 0, '2025-06-30 23:59:59', 1, '2026-03-14 16:47:03', 'admin1'),
(4, 'XXC', 20, '1000.00', 100, 9, '2030-05-04 20:20:00', 1, '2026-03-14 17:06:47', '0'),
(5, 'TESS', 20, '100.00', 100, 0, '2027-05-24 09:12:00', 0, '2026-03-16 06:56:30', '0');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_email` varchar(200) DEFAULT NULL,
  `rating` int(1) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name_en` varchar(200) NOT NULL,
  `name_fr` varchar(200) DEFAULT NULL,
  `name_ar` varchar(200) DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `locations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name_en`, `name_fr`, `name_ar`, `description_en`, `price`, `locations`, `category_id`, `main_image_url`, `images`, `stock_quantity`, `discount_quantity`, `discount_price`, `rating`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'testing eng', 'testing fr', 'testing ar', 'test', '400.00', '[\"[\\\"alger\\\",\\\"oran\\\"]\"]', 0, 'uploads/services/main_1773647330_69b7b5e286371.jpeg', '[\"uploads/services/main_1773647330_69b7b5e286371.jpeg\",\"uploads/services/img_1773647330_69b7b5e286479_0.jpeg\",\"uploads/services/img_1773647330_69b7b5e286526_1.jpeg\",\"uploads/services/img_1773647330_69b7b5e28662b_2.jpeg\",\"uploads/services/img_1773647330_69b7b5e2866d1_3.jpeg\"]', 100, 0, '0.00', '0.0', 1, '2026-03-16 07:48:50', '2026-03-16 07:48:50');

-- --------------------------------------------------------

--
-- Table structure for table `services_orders`
--

CREATE TABLE `services_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `wilaya` varchar(100) DEFAULT NULL,
  `car_model` varchar(100) NOT NULL,
  `car_type` varchar(50) NOT NULL,
  `service_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `service_orders`
--

CREATE TABLE `service_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `wilaya` varchar(100) DEFAULT NULL,
  `car_model` varchar(100) NOT NULL,
  `car_type` varchar(50) NOT NULL,
  `service_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'delivery_home_price', '700', '2026-03-14 16:47:03'),
(2, 'delivery_desk_price', '400', '2026-03-14 16:47:03'),
(3, 'currency', 'DZD', '2026-03-14 16:47:03'),
(4, 'site_name', 'LEA Products', '2026-03-14 16:47:03'),
(5, 'email_support', 'leaperformance16@gmail.com', '2026-03-14 16:47:03'),
(6, 'phone_support', '+213558449107', '2026-03-14 16:47:03');

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(200) NOT NULL,
  `password` varchar(255) NOT NULL,
  `orders_confirmed` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendors`
--

INSERT INTO `vendors` (`id`, `first_name`, `last_name`, `phone`, `email`, `password`, `orders_confirmed`, `is_active`, `created_at`) VALUES
(1, 'Sidahmed', 'SITAYEB', '0551675483', 's.sitayeb@etu.univ-mascara.dz', '$2y$10$Uvuglyukes//88llgf.5RuWhq00an4xYydwxlirWt86aXXSlnX.Nu', 0, 1, '2026-03-16 06:56:53'),
(4, 'Sidahmeda', 'TAYEBa', '0551675483', 's.sitayeb@etu.univ-mascara.dza', '$2y$10$j6xOvnalkob5gu3HhwIsyOMlLtgajVmH2hc9wiBw4M1fyA4WcANK2', 0, 1, '2026-03-16 06:58:12'),
(6, 'Sidahmeda', 'TAYEBa', '0551675483', 's.sitayebb@etu.univ-mascara.dz', '$2y$10$6.2VQFGvifoLWaNPNIoeHe5YmnOqGyALPwCUUeStBJsST2SBfiSm.', 0, 1, '2026-03-16 06:59:37'),
(7, 'blaze', 'blaze', '90234834', 'mail@mail.com', '$2y$10$8YhVOyh.xsFPba8/DAdRhOtN/FyGYuWqOoaFguQs027ekXNMulZc2', 2, 1, '2026-03-16 07:22:49');

-- --------------------------------------------------------

--
-- Table structure for table `visits`
--

CREATE TABLE `visits` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `referrer` varchar(255) DEFAULT NULL,
  `page_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `visits`
--

INSERT INTO `visits` (`id`, `ip_address`, `visit_date`, `visit_time`, `user_agent`, `referrer`, `page_url`, `created_at`) VALUES
(1, '41.99.33.122', '2026-03-14', '12:50:25', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '', '/', '2026-03-14 16:50:25'),
(2, '41.201.164.7', '2026-03-14', '13:34:04', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/index.php', '/index.php?i=1', '2026-03-14 17:34:04'),
(3, '41.99.48.200', '2026-03-14', '19:59:47', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.3 Mobile/15E148 Safari/604.1', 'https://leaproduct.infinityfreeapp.com/', '/?i=1', '2026-03-14 23:59:47'),
(4, '41.201.164.10', '2026-03-14', '21:40:12', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/index.php?i=1', '/index.php?i=2', '2026-03-15 01:40:13'),
(5, '41.99.33.122', '2026-03-15', '00:04:47', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/dashboard.php?tab=products', '/image/svg+xml,%3Csvg%20xmlns=\'http://www.w3.org/2000/svg\'%20fill=\'%232e4391\'%20viewBox=\'0%200%2020%2020\'%3E%3Cpath%20d=\'M5.293%207.293a1%201%200%20011.414%200L10%2010.586l3.293-3.293a1%201%200%20111.414%201.414l-4%204a1%201%200%2001-1.414%200l-4-4a1%201%', '2026-03-15 04:04:47'),
(6, '41.201.164.7', '2026-03-15', '00:48:18', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/?lang=fr', '/?lang=fr&i=1', '2026-03-15 04:48:18'),
(7, '41.201.164.10', '2026-03-15', '01:00:17', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/dashboard', '/dashboard?i=1', '2026-03-15 05:00:17'),
(8, '105.102.215.28', '2026-03-15', '02:04:40', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.1 Mobile/15E148 Safari/604.1', 'https://leaproduct.infinityfreeapp.com/', '/?i=1', '2026-03-15 06:04:40'),
(9, '41.201.164.6', '2026-03-15', '02:10:10', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/?i=1', '/?i=2', '2026-03-15 06:10:10'),
(10, '154.244.23.227', '2026-03-15', '02:10:21', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Mobile Safari/537.36', 'https://leaproduct.infinityfreeapp.com/', '/?i=1', '2026-03-15 06:10:20'),
(11, '74.125.208.40', '2026-03-15', '02:10:22', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36 (compatible; Google-Read-Aloud; +https://support.google.com/webmasters/answer/1061943)', '', '/?i=1', '2026-03-15 06:10:22'),
(12, '66.102.9.135', '2026-03-15', '02:10:23', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36 (compatible; Google-Read-Aloud; +https://support.google.com/webmasters/answer/1061943)', '', '/?i=1', '2026-03-15 06:10:22'),
(13, '66.249.83.98', '2026-03-15', '02:10:23', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Mobile Safari/537.36 (compatible; Google-Read-Aloud; +https://support.google.com/webmasters/answer/1061943)', '', '/?i=1', '2026-03-15 06:10:22'),
(14, '41.201.164.11', '2026-03-15', '03:02:02', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/dashboard.php?login=required', '/favicon.ico', '2026-03-15 07:02:01'),
(15, '41.98.166.60', '2026-03-15', '04:16:12', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '', '/', '2026-03-15 08:16:12'),
(16, '105.235.138.144', '2026-03-15', '15:45:58', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.3 Mobile/15E148 Safari/604.1', 'https://leaproduct.infinityfreeapp.com/?lang=en&i=1', '/?lang=en&i=2', '2026-03-15 19:45:58'),
(17, '41.98.166.60', '2026-03-16', '00:37:24', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/product/30?i=1', '/product/image/svg+xml,%3Csvg%20xmlns=\'http://www.w3.org/2000/svg\'%20fill=\'%232e4391\'%20viewBox=\'0%200%2020%2020\'%3E%3Cpath%20d=\'M5.293%207.293a1%201%200%20011.414%200L10%2010.586l3.293-3.293a1%201%200%20111.414%201.414l-4%204a1%201%200%2001-1.414%200l-4-', '2026-03-16 04:37:25'),
(18, '41.201.164.11', '2026-03-16', '02:57:17', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/mini_dashboard.php?i=1', '/favicon.ico', '2026-03-16 06:57:17'),
(19, '41.201.164.6', '2026-03-16', '03:48:58', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/dashboard.php?tab=add_service&i=1', '/favicon.ico', '2026-03-16 07:48:58'),
(20, '41.99.26.121', '2026-03-16', '04:16:46', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/products/29.php', '/index.php', '2026-03-16 08:16:46'),
(21, '105.235.139.115', '2026-03-16', '05:01:51', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.3 Mobile/15E148 Safari/604.1', 'https://leaproduct.infinityfreeapp.com/index.php', '/index.php?i=1', '2026-03-16 09:01:51'),
(22, '154.243.178.121', '2026-03-16', '20:39:32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/', '/?i=1', '2026-03-17 00:39:32'),
(23, '41.201.164.7', '2026-03-16', '20:39:40', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 'https://leaproduct.infinityfreeapp.com/?i=1', '/?i=2', '2026-03-17 00:39:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_name_en` (`name_en`);

--
-- Indexes for table `delivery_settings`
--
ALTER TABLE `delivery_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_delivery_type` (`delivery_type`);

--
-- Indexes for table `promo_codes`
--
ALTER TABLE `promo_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_code` (`code`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `visits`
--
ALTER TABLE `visits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_daily_visit` (`ip_address`,`visit_date`),
  ADD KEY `idx_visit_date` (`visit_date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `delivery_settings`
--
ALTER TABLE `delivery_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `promo_codes`
--
ALTER TABLE `promo_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services_orders`
--
ALTER TABLE `services_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_orders`
--
ALTER TABLE `service_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `visits`
--
ALTER TABLE `visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;