<?php
/**
 * Конфигурационный файл
 */

// Настройки базы данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'door_service');
define('DB_USER', 'root');
define('DB_PASS', 'root'); // Стандартный пароль OpenServer
define('DB_CHARSET', 'utf8mb4');

// Настройки Telegram бота
define('TELEGRAM_BOT_TOKEN', '');
define('TELEGRAM_ADMIN_IDS', '');

// Настройки компании
define('COMPANY_NAME', 'ДВЕРИ ПРЕМИУМ');
define('COMPANY_PHONE', '+7 (XXX) XXX-XX-XX');
define('COMPANY_ADDRESS', 'Ваш город, ул. Примерная, д. 1');
define('COMPANY_INFO', 'Профессиональный сервис по установке и ремонту дверей. Работаем с 2010 года. Гарантия качества!');

// Настройки рабочего времени
define('WORK_START', '08:00');
define('WORK_END', '20:00');
define('WORK_HOURS', 'Ежедневно с 8:00 до 20:00');
define('SLOT_DURATION', 2); // длительность слота в часах
define('BOOKING_DAYS', 14); // дней для бронирования

// Настройки сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Настройки времени
date_default_timezone_set('Europe/Moscow');

// Обработка ошибок
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Автозагрузка классов
spl_autoload_register(function ($class) {
    if (file_exists($class . '.php')) {
        require_once $class . '.php';
    }
});

// Функция для экранирования вывода (только если еще не определена)
if (!function_exists('e')) {
    function e($text) {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }
}