-- phpMyAdmin SQL Dump
-- version 5.1.3
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Ноя 29 2025 г., 08:48
-- Версия сервера: 10.5.15-MariaDB
-- Версия PHP: 8.0.18

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `door_service`
--

-- --------------------------------------------------------

--
-- Структура таблицы `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL COMMENT 'order, client, master, etc.',
  `entity_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `entity_type`, `entity_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(1, 2, 'register', 'admin', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 YaBrowser/25.10.0.0 Safari/537.36', NULL, '2025-11-21 22:08:34'),
(2, 2, 'login', 'admin', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 YaBrowser/25.10.0.0 Safari/537.36', NULL, '2025-11-21 22:08:59'),
(3, 2, 'login', 'admin', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 YaBrowser/25.10.0.0 Safari/537.36', NULL, '2025-11-22 03:06:37'),
(4, 2, 'login', 'admin', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 YaBrowser/25.10.0.0 Safari/537.36', NULL, '2025-11-22 03:06:41'),
(5, 2, 'login', 'admin', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 YaBrowser/25.10.0.0 Safari/537.36', NULL, '2025-11-22 10:47:29'),
(6, 2, 'login', 'admin', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 YaBrowser/25.10.0.0 Safari/537.36', NULL, '2025-11-26 23:15:55');

-- --------------------------------------------------------

--
-- Структура таблицы `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','manager','viewer') DEFAULT 'manager',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `full_name`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@doors.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор', 'admin', 1, NULL, '2025-11-21 10:11:44', '2025-11-21 10:11:44'),
(2, 'admin1', 'admin1@doors.ru', '$2y$10$6XtA4CMnkiG/7F4viScaqeOm4mPOegSQ8EeaDNB9NLmbaxxzeMrb6', 'Rishat', 'manager', 1, '2025-11-26 23:15:55', '2025-11-21 22:08:34', '2025-11-26 23:15:55');

-- --------------------------------------------------------

--
-- Структура таблицы `bot_states`
--

CREATE TABLE `bot_states` (
  `user_id` bigint(20) NOT NULL,
  `chat_id` bigint(20) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Структура таблицы `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `telegram_id` bigint(20) DEFAULT NULL,
  `telegram_username` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `total_orders` int(11) DEFAULT 0,
  `total_spent` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `clients`
--

INSERT INTO `clients` (`id`, `name`, `phone`, `email`, `address`, `telegram_id`, `telegram_username`, `notes`, `total_orders`, `total_spent`, `created_at`, `updated_at`) VALUES
(1, 'Ришат', '+79965800597', '', '', 1003669720, NULL, NULL, 0, '0.00', '2025-11-28 05:03:32', '2025-11-28 05:03:32'),
(2, 'мал вяч', '+78005555656', '', '', 1222050915, NULL, NULL, 0, '0.00', '2025-11-28 06:41:32', '2025-11-28 06:41:32'),
(3, 'Яна', '89670024085', '', '', 1093344774, NULL, NULL, 0, '0.00', '2025-11-28 06:41:47', '2025-11-28 06:41:47'),
(4, 'Слепцов Илья', '+79755677698', '', '', 5392026214, NULL, NULL, 0, '0.00', '2025-11-28 06:42:20', '2025-11-28 06:42:20'),
(5, 'мария', '89999999999', '', '', 770277520, NULL, NULL, 0, '0.00', '2025-11-28 12:23:33', '2025-11-28 12:23:33'),
(6, 'Виктория', '+89999999999', '', '', 1147423784, NULL, NULL, 0, '0.00', '2025-11-28 12:26:02', '2025-11-28 12:26:02');

-- --------------------------------------------------------

--
-- Структура таблицы `door_types`
--

CREATE TABLE `door_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `base_price` decimal(10,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `door_types`
--

INSERT INTO `door_types` (`id`, `name`, `base_price`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Межкомнатная деревянная', '3000.00', NULL, 1, 1, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(2, 'Входная металлическая', '4500.00', NULL, 1, 2, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(3, 'Входная бронированная', '6000.00', NULL, 1, 3, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(4, 'Раздвижная система', '4000.00', NULL, 1, 4, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(5, 'Стеклянная дверь', '5000.00', NULL, 1, 5, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(6, 'Пластиковая дверь', '3500.00', NULL, 1, 6, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(7, 'Противопожарная дверь', '5500.00', NULL, 1, 7, '2025-11-21 10:11:45', '2025-11-21 10:11:45');

-- --------------------------------------------------------

--
-- Структура таблицы `masters`
--

CREATE TABLE `masters` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telegram_id` bigint(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `experience_years` int(11) DEFAULT 0,
  `rating` decimal(2,1) DEFAULT 5.0,
  `is_active` tinyint(1) DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `masters`
--

INSERT INTO `masters` (`id`, `name`, `phone`, `email`, `telegram_id`, `photo`, `experience_years`, `rating`, `is_active`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'Алексей Петров', '+7 (999) 111-11-11', NULL, NULL, NULL, 8, '5.0', 1, NULL, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(2, 'Иван Сидоров', '+7 (999) 222-22-22', NULL, NULL, NULL, 10, '5.0', 1, NULL, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(3, 'Михаил Козлов', '+7 (999) 333-33-33', NULL, NULL, NULL, 5, '5.0', 1, NULL, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(4, 'Сергей Новиков', '+7 (999) 444-44-44', NULL, NULL, NULL, 7, '5.0', 1, NULL, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(5, 'Дмитрий Морозов', '+7 (999) 555-55-55', NULL, NULL, NULL, 6, '5.0', 1, NULL, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(6, 'Иван Петров', '+7 912 345-67-89', NULL, NULL, NULL, 0, '5.0', 1, NULL, '2025-11-27 12:43:24', '2025-11-27 12:43:24'),
(7, 'Сергей Сидоров', '+7 912 345-67-90', NULL, NULL, NULL, 0, '5.0', 1, NULL, '2025-11-27 12:43:24', '2025-11-27 12:43:24'),
(8, 'Алексей Козлов', '+7 912 345-67-91', NULL, NULL, NULL, 0, '5.0', 1, NULL, '2025-11-27 12:43:24', '2025-11-27 12:43:24');

-- --------------------------------------------------------

--
-- Структура таблицы `master_services`
--

CREATE TABLE `master_services` (
  `id` int(11) NOT NULL,
  `master_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `master_services`
--

INSERT INTO `master_services` (`id`, `master_id`, `service_id`, `created_at`) VALUES
(1, 1, 1, '2025-11-27 12:44:01'),
(2, 1, 2, '2025-11-27 12:44:01'),
(3, 1, 5, '2025-11-27 12:44:01'),
(4, 2, 1, '2025-11-27 12:44:01'),
(5, 2, 3, '2025-11-27 12:44:01'),
(6, 2, 4, '2025-11-27 12:44:01'),
(7, 3, 2, '2025-11-27 12:44:01'),
(8, 3, 4, '2025-11-27 12:44:01'),
(9, 3, 6, '2025-11-27 12:44:01');

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(20) DEFAULT NULL COMMENT 'Номер заказа для документов',
  `client_id` int(11) NOT NULL,
  `master_id` int(11) NOT NULL,
  `service_type_id` int(11) NOT NULL,
  `door_type_id` int(11) DEFAULT NULL,
  `address` text NOT NULL,
  `order_date` date NOT NULL,
  `order_time` time NOT NULL,
  `status` enum('new','confirmed','in_progress','completed','cancelled') DEFAULT 'new',
  `base_price` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `total_price` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('pending','partial','paid','refunded') DEFAULT 'pending',
  `payment_method` enum('cash','card','transfer','online') DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL COMMENT 'Внутренние заметки',
  `created_by` int(11) DEFAULT NULL COMMENT 'ID админа, создавшего заказ',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `client_id`, `master_id`, `service_type_id`, `door_type_id`, `address`, `order_date`, `order_time`, `status`, `base_price`, `discount`, `total_price`, `payment_status`, `payment_method`, `notes`, `admin_notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'ORD-202511-00001', 1, 2, 3, 2, 'г. Москва, ул. Примерная, д. 10, кв. 25, подъезд 3, этаж 5, код 1234', '2025-12-02', '12:00:00', 'cancelled', '0.00', '0.00', '4500.00', 'pending', 'cash', '', NULL, NULL, '2025-11-28 05:04:38', '2025-11-28 05:05:48'),
(2, 'ORD-202511-00002', 1, 3, 2, 7, 'г. Москва, ул. Примерная, д. 10, кв. 25, подъезд 3, этаж 5, код 1234', '2025-12-02', '12:00:00', 'cancelled', '0.00', '0.00', '5500.00', 'pending', 'cash', '', NULL, NULL, '2025-11-28 05:16:39', '2025-11-28 05:16:55'),
(3, 'ORD-202511-00003', 1, 2, 3, 2, 'г. Москва, ул. Примерная, д. 10, кв. 25, подъезд 3, этаж 5, код 1234', '2025-12-02', '12:00:00', 'new', '0.00', '0.00', '4500.00', 'pending', 'cash', '', NULL, NULL, '2025-11-28 05:22:53', '2025-11-28 05:22:53'),
(4, 'ORD-202511-00004', 4, 3, 2, 3, 'г. Москва, ул. Примерная, д. 10, кв. 25, подъезд 3, этаж 5, код 1234', '2025-12-02', '16:00:00', 'new', '0.00', '0.00', '6000.00', 'pending', 'cash', '', NULL, NULL, '2025-11-28 06:43:55', '2025-11-28 06:43:55'),
(5, 'ORD-202511-00005', 2, 3, 6, 2, 'Г. Москва, ул. Примерная, д. 43, кв. 15', '2025-12-01', '10:00:00', 'cancelled', '0.00', '0.00', '4500.00', 'pending', 'cash', '', NULL, NULL, '2025-11-28 06:44:19', '2025-11-28 06:46:10'),
(6, 'ORD-202511-00006', 5, 2, 3, NULL, 'примерная улица кв 101', '2025-12-02', '12:00:00', 'cancelled', '0.00', '0.00', NULL, 'pending', 'cash', '', NULL, NULL, '2025-11-28 12:24:31', '2025-11-28 12:24:47'),
(7, 'ORD-202511-00007', 5, 1, 5, NULL, 'примерная', '2025-12-01', '10:00:00', 'cancelled', '0.00', '0.00', NULL, 'pending', 'cash', '', NULL, NULL, '2025-11-28 12:26:35', '2025-11-28 12:26:42'),
(8, 'ORD-202511-00008', 6, 3, 4, 1, 'Сумской проезд 8', '2025-12-09', '14:00:00', 'cancelled', '0.00', '0.00', '3000.00', 'pending', 'cash', '', NULL, NULL, '2025-11-28 12:27:00', '2025-11-28 12:27:08');

--
-- Триггеры `orders`
--
DELIMITER $$
CREATE TRIGGER `before_order_insert` BEFORE INSERT ON `orders` FOR EACH ROW BEGIN
    IF NEW.order_number IS NULL OR NEW.order_number = '' THEN
        SET NEW.order_number = CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m'), '-', LPAD((SELECT COALESCE(MAX(id), 0) + 1 FROM orders), 5, '0'));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `orders_view`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `orders_view` (
`id` int(11)
,`order_number` varchar(20)
,`order_date` date
,`order_time` time
,`status` enum('new','confirmed','in_progress','completed','cancelled')
,`total_price` decimal(10,2)
,`payment_status` enum('pending','partial','paid','refunded')
,`address` text
,`notes` text
,`created_at` timestamp
,`client_id` int(11)
,`client_name` varchar(100)
,`client_phone` varchar(20)
,`client_email` varchar(100)
,`master_id` int(11)
,`master_name` varchar(100)
,`master_phone` varchar(20)
,`service_type_id` int(11)
,`service_name` varchar(100)
,`door_type_id` int(11)
,`door_type_name` varchar(100)
,`door_base_price` decimal(10,2)
);

-- --------------------------------------------------------

--
-- Структура таблицы `order_history`
--

CREATE TABLE `order_history` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL COMMENT 'created, status_changed, edited, cancelled',
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Структура таблицы `service_types`
--

CREATE TABLE `service_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `service_types`
--

INSERT INTO `service_types` (`id`, `name`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Установка дверей', 'Профессиональная установка дверей любой сложности', 1, 1, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(2, 'Ремонт дверей', 'Ремонт дверей, включая сложные случаи', 1, 2, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(3, 'Замена фурнитуры', 'Замена ручек, замков, петель и другой фурнитуры', 1, 3, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(4, 'Реставрация дверей', 'Полная реставрация старых дверей', 1, 4, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(5, 'Регулировка дверей', 'Регулировка петель, доводчиков, устранение скрипа', 1, 5, '2025-11-21 10:11:45', '2025-11-21 10:11:45'),
(6, 'Установка входной двери', 'Полная установка входной металлической двери', 1, 0, '2025-11-27 12:42:22', '2025-11-27 12:42:22'),
(7, 'Установка межкомнатной двери', 'Установка межкомнатных дверей любого типа', 1, 0, '2025-11-27 12:42:22', '2025-11-27 12:42:22'),
(8, 'Ремонт дверной коробки', 'Ремонт и укрепление дверной коробки', 1, 0, '2025-11-27 12:42:22', '2025-11-27 12:42:22'),
(9, 'Замена петель', 'Замена дверных петель и регулировка', 1, 0, '2025-11-27 12:42:22', '2025-11-27 12:42:22'),
(10, 'Врезка замка', 'Врезка и установка дверных замков', 1, 0, '2025-11-27 12:42:22', '2025-11-27 12:42:22'),
(11, 'Ремонт доводчика', 'Ремонт и регулировка дверного доводчика', 1, 0, '2025-11-27 12:42:22', '2025-11-27 12:42:22');

-- --------------------------------------------------------

--
-- Структура таблицы `settings`
--

CREATE TABLE `settings` (
  `key` varchar(50) NOT NULL,
  `value` text DEFAULT NULL,
  `type` enum('text','number','boolean','json') DEFAULT 'text',
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `settings`
--

INSERT INTO `settings` (`key`, `value`, `type`, `description`, `updated_at`) VALUES
('booking_days', '14', 'number', 'Дней для бронирования вперёд', '2025-11-21 10:11:46'),
('company_address', 'г. Москва, ул. Дверная, д. 10', 'text', 'Адрес компании', '2025-11-21 10:11:46'),
('company_email', 'info@doors-premium.ru', 'text', 'Email компании', '2025-11-21 10:11:46'),
('company_inn', '7701234567', 'text', 'ИНН компании', '2025-11-21 10:11:46'),
('company_name', 'ДВЕРИ ПРЕМИУМ', 'text', 'Название компании', '2025-11-21 10:11:46'),
('company_phone', '+7 (495) 123-45-67', 'text', 'Телефон компании', '2025-11-21 10:11:46'),
('slot_duration', '2', 'number', 'Длительность слота (часы)', '2025-11-21 10:11:46'),
('telegram_admin_ids', '1003669720', 'text', 'ID админов Telegram (через запятую)', '2025-11-21 22:27:43'),
('telegram_bot_token', '8493036584:AAHOsrkcPsHxYfnKM32XFi83SqLvyrTtOw0', 'text', 'Токен Telegram бота', '2025-11-21 22:27:43'),
('work_end', '20:00', 'text', 'Конец рабочего дня', '2025-11-21 10:11:46'),
('work_hours', '8:00 - 20:00', 'text', 'Время работы', '2025-11-21 10:11:46'),
('work_start', '08:00', 'text', 'Начало рабочего дня', '2025-11-21 10:11:46');

-- --------------------------------------------------------

--
-- Структура таблицы `user_states`
--

CREATE TABLE `user_states` (
  `id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `step` varchar(50) DEFAULT NULL,
  `data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Дамп данных таблицы `user_states`
--

INSERT INTO `user_states` (`id`, `user_id`, `step`, `data`, `created_at`, `updated_at`) VALUES
(38, 1093344774, 'order_service', '{\"client_id\":3}', '2025-11-28 06:42:13', '2025-11-28 06:42:13'),
(64, 1003669720, 'order_service', '{\"client_id\":1}', '2025-11-28 12:21:24', '2025-11-28 12:21:24');

-- --------------------------------------------------------

--
-- Структура для представления `orders_view`
--
DROP TABLE IF EXISTS `orders_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`%` SQL SECURITY DEFINER VIEW `orders_view`  AS SELECT `o`.`id` AS `id`, `o`.`order_number` AS `order_number`, `o`.`order_date` AS `order_date`, `o`.`order_time` AS `order_time`, `o`.`status` AS `status`, `o`.`total_price` AS `total_price`, `o`.`payment_status` AS `payment_status`, `o`.`address` AS `address`, `o`.`notes` AS `notes`, `o`.`created_at` AS `created_at`, `c`.`id` AS `client_id`, `c`.`name` AS `client_name`, `c`.`phone` AS `client_phone`, `c`.`email` AS `client_email`, `m`.`id` AS `master_id`, `m`.`name` AS `master_name`, `m`.`phone` AS `master_phone`, `st`.`id` AS `service_type_id`, `st`.`name` AS `service_name`, `dt`.`id` AS `door_type_id`, `dt`.`name` AS `door_type_name`, `dt`.`base_price` AS `door_base_price` FROM ((((`orders` `o` left join `clients` `c` on(`o`.`client_id` = `c`.`id`)) left join `masters` `m` on(`o`.`master_id` = `m`.`id`)) left join `service_types` `st` on(`o`.`service_type_id` = `st`.`id`)) left join `door_types` `dt` on(`o`.`door_type_id` = `dt`.`id`))  ;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created` (`created_at`);

--
-- Индексы таблицы `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Индексы таблицы `bot_states`
--
ALTER TABLE `bot_states`
  ADD PRIMARY KEY (`user_id`);

--
-- Индексы таблицы `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone_unique` (`phone`);

--
-- Индексы таблицы `door_types`
--
ALTER TABLE `door_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Индексы таблицы `masters`
--
ALTER TABLE `masters`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `master_services`
--
ALTER TABLE `master_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_master_service` (`master_id`,`service_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `service_type_id` (`service_type_id`),
  ADD KEY `door_type_id` (`door_type_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_order_date` (`order_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_client` (`client_id`),
  ADD KEY `idx_master` (`master_id`);

--
-- Индексы таблицы `order_history`
--
ALTER TABLE `order_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `idx_order` (`order_id`);

--
-- Индексы таблицы `service_types`
--
ALTER TABLE `service_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Индексы таблицы `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`key`);

--
-- Индексы таблицы `user_states`
--
ALTER TABLE `user_states`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user` (`user_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `door_types`
--
ALTER TABLE `door_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT для таблицы `masters`
--
ALTER TABLE `masters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `master_services`
--
ALTER TABLE `master_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `order_history`
--
ALTER TABLE `order_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `service_types`
--
ALTER TABLE `service_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT для таблицы `user_states`
--
ALTER TABLE `user_states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `master_services`
--
ALTER TABLE `master_services`
  ADD CONSTRAINT `master_services_ibfk_1` FOREIGN KEY (`master_id`) REFERENCES `masters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `master_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `service_types` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`master_id`) REFERENCES `masters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_4` FOREIGN KEY (`door_type_id`) REFERENCES `door_types` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `order_history`
--
ALTER TABLE `order_history`
  ADD CONSTRAINT `order_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_history_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
