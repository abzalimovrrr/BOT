<?php
/**
 * Telegram Bot для сервиса "ДВЕРИ ПРЕМИУМ"
 * Полная версия с управлением из админ-панели
 */

require_once 'config.php';
require_once 'Database.php';

// Настройка логирования
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    $formattedMessage = "[$timestamp] $message\n";
    
    // Только вывод в консоль
    echo $formattedMessage;
    
    // Файловое логирование отключено из-за проблем с блокировкой
    // Для отладки можно временно включить:
    /*
    try {
        @file_put_contents(__DIR__ . '/bot_debug.log', $formattedMessage, FILE_APPEND);
    } catch (Exception $e) {
        // Игнорируем ошибки записи
    }
    */
}

// Сохранение PID
function savePid() {
    $pidFile = __DIR__ . '/bot.pid';
    file_put_contents($pidFile, getmypid());
    logMessage("Сохранён PID: " . getmypid());
}

// Обработчик сигналов для корректного завершения
if (function_exists('pcntl_signal')) {
    declare(ticks = 1);
    pcntl_signal(SIGTERM, function() {
        logMessage("Получен сигнал SIGTERM, завершение работы...");
        exit(0);
    });
    pcntl_signal(SIGINT, function() {
        logMessage("Получен сигнал SIGINT, завершение работы...");
        exit(0);
    });
}

class TelegramBot {
    private $token;
    private $apiUrl;
    
    public function __construct($token) {
        $this->token = $token;
        $this->apiUrl = "https://api.telegram.org/bot{$token}/";
    }
    
    public function request($method, $params = []) {
        $ch = curl_init($this->apiUrl . $method);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($params),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 60
        ]);
        $result = curl_exec($ch);
        
        if (curl_errno($ch)) {
            logMessage("CURL Error: " . curl_error($ch));
        }
        
        curl_close($ch);
        return json_decode($result, true);
    }
    
    public function sendMessage($chatId, $text, $keyboard = null) {
        $params = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML'];
        if ($keyboard) $params['reply_markup'] = $keyboard;
        return $this->request('sendMessage', $params);
    }
    
    public function getUpdates($offset = 0) {
        return $this->request('getUpdates', ['offset' => $offset, 'timeout' => 30]);
    }
    
    public function editMessageReplyMarkup($chatId, $messageId, $keyboard = null) {
        $params = [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ];
        if ($keyboard) $params['reply_markup'] = $keyboard;
        return $this->request('editMessageReplyMarkup', $params);
    }
}

class DoorServiceBot {
    private $bot;
    private $db;
    private $adminIds = [];
    
    public function __construct() {
        $this->db = new Database();
        $token = $this->db->getSetting('telegram_bot_token');
        if (!$token) {
            throw new Exception("❌ Ошибка: Укажите токен бота в настройках админ-панели (telegram_bot_token)");
        }
        $this->bot = new TelegramBot($token);
        
        $adminIdsStr = $this->db->getSetting('telegram_admin_ids');
        if ($adminIdsStr) {
            $this->adminIds = array_map('intval', explode(',', $adminIdsStr));
        }
        
        logMessage("✅ Бот инициализирован с токеном: " . substr($token, 0, 10) . "...");
        logMessage("✅ Админы: " . ($adminIdsStr ?: 'не указаны'));
    }
    
    // ==================== КЛАВИАТУРЫ ====================
    
    private function mainKeyboard($userId = null) {
        $buttons = [
            [['text' => '📝 Заказать услугу'], ['text' => '❌ Отменить заказ']],
            [['text' => '📅 Мои заказы'], ['text' => '👤 Регистрация']],
            [['text' => 'ℹ️ О компании'], ['text' => '💰 Прайс-лист']]
        ];
        if (in_array($userId, $this->adminIds)) {
            $buttons[] = [['text' => '👨‍💻 Админ']];
        }
        return ['keyboard' => $buttons, 'resize_keyboard' => true];
    }
    
    private function adminKeyboard() {
        return ['keyboard' => [
            [['text' => '📊 Статистика'], ['text' => '📋 Все заказы']],
            [['text' => '👷 Мастера'], ['text' => '🛠 Услуги']],
            [['text' => '🔙 Главное меню']]
        ], 'resize_keyboard' => true];
    }
    
    private function keyboard($items, $back = false, $menu = false) {
        $kb = [];
        $chunkSize = 2; // Количество кнопок в ряду
        
        // Разбиваем массив на ряды по 2 кнопки
        $chunks = array_chunk($items, $chunkSize);
        foreach ($chunks as $chunk) {
            $row = [];
            foreach ($chunk as $item) {
                $row[] = ['text' => $item];
            }
            $kb[] = $row;
        }
        
        // Добавляем кнопки навигации
        $navRow = [];
        if ($back) $navRow[] = ['text' => '🔙 Назад'];
        if ($menu) $navRow[] = ['text' => '🔙 Главное меню'];
        if (!empty($navRow)) $kb[] = $navRow;
        
        return ['keyboard' => $kb, 'resize_keyboard' => true];
    }
    
    private function inlineKeyboard($buttons) {
        return ['inline_keyboard' => $buttons];
    }
    
    // ==================== ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ====================
    
    private function getAvailableDates() {
        $days = (int)$this->db->getSetting('booking_days') ?: 14;
        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("+{$i} days"));
            $dates[] = $this->formatDate($date);
        }
        return $dates;
    }
    
    private function getTimeSlots() {
        $start = $this->db->getSetting('work_start') ?: '08:00';
        $end = $this->db->getSetting('work_end') ?: '20:00';
        $duration = (int)($this->db->getSetting('slot_duration') ?: 2);
        
        $slots = [];
        $current = strtotime($start);
        $endTime = strtotime($end);
        
        while ($current < $endTime) {
            $slots[] = date('H:i', $current);
            $current += $duration * 3600;
        }
        return $slots;
    }
    
    private function formatDate($date) {
        $days = ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];
        $d = new DateTime($date);
        return $date . ' (' . $days[(int)$d->format('w')] . ')';
    }
    
    private function extractDate($str) {
        return explode(' ', $str)[0];
    }
    
    private function getAvailableSlots($masterId, $date) {
        $allSlots = $this->getTimeSlots();
        $busySlots = $this->db->getMasterBusySlots($masterId, $date);
        return array_values(array_diff($allSlots, $busySlots));
    }
    
    private function getStatusLabel($status) {
        $labels = [
            'new' => '🆕 Новый',
            'confirmed' => '✅ Подтверждён',
            'in_progress' => '🔄 В работе',
            'completed' => '🏁 Завершён',
            'cancelled' => '❌ Отменён'
        ];
        return $labels[$status] ?? $status;
    }
    
    // ==================== ОБРАБОТЧИКИ КОМАНД ====================
    
    public function handleMessage($msg) {
        $chatId = $msg['chat']['id'];
        $userId = $msg['from']['id'];
        $text = $msg['text'] ?? '';
        $name = $msg['from']['first_name'] ?? 'Пользователь';
        
        logMessage("📨 Сообщение от $userId ($name): $text");
        
        // Получаем состояние пользователя
        $userState = $this->db->getUserState($userId);
        $step = $userState['step'] ?? '';
        $data = json_decode($userState['data'] ?? '{}', true);
        
        // Обработка команд
        if (strpos($text, '/') === 0) {
            $this->handleCommand($chatId, $userId, $text, $name);
            return;
        }
        
        // Обработка состояний
        if ($step) {
            $this->handleState($chatId, $userId, $text, $step, $data);
            return;
        }
        
        // Обработка основного меню
        $this->handleMainMenu($chatId, $userId, $text);
    }
    
    private function handleCommand($chatId, $userId, $text, $name) {
        switch ($text) {
            case '/start':
                $this->sendWelcomeMessage($chatId, $userId, $name);
                break;
                
            case '/help':
                $this->sendHelpMessage($chatId, $userId);
                break;
                
            case '/admin':
                if (in_array($userId, $this->adminIds)) {
                    $this->showAdminMenu($chatId);
                } else {
                    $this->bot->sendMessage($chatId, "⛔ У вас нет прав администратора");
                }
                break;
                
            default:
                $this->bot->sendMessage($chatId, 
                    "❓ Неизвестная команда. Используйте /help для списка команд.",
                    $this->mainKeyboard($userId)
                );
        }
    }
    
    private function handleState($chatId, $userId, $text, $step, $data) {
        // Навигация назад
        if ($text === '🔙 Назад' || $text === '🔙 Главное меню') {
            $this->db->clearUserState($userId);
            $this->showMainMenu($chatId, $userId);
            return;
        }
        
        // Обработка состояний по шагам
        switch ($step) {
            case 'registration_name':
                $this->handleRegistrationName($chatId, $userId, $text, $data);
                break;
                
            case 'registration_phone':
                $this->handleRegistrationPhone($chatId, $userId, $text, $data);
                break;
                
            case 'order_service':
                $this->handleOrderService($chatId, $userId, $text, $data);
                break;
                
            case 'order_door_type':
                $this->handleOrderDoorType($chatId, $userId, $text, $data);
                break;
                
            case 'order_master':
                $this->handleOrderMaster($chatId, $userId, $text, $data);
                break;
                
            case 'order_date':
                $this->handleOrderDate($chatId, $userId, $text, $data);
                break;
                
            case 'order_time':
                $this->handleOrderTime($chatId, $userId, $text, $data);
                break;
                
            case 'order_address':
                $this->handleOrderAddress($chatId, $userId, $text, $data);
                break;
                
            case 'order_confirm':
                $this->handleOrderConfirm($chatId, $userId, $text, $data);
                break;
                
            case 'cancel_order_select':
                $this->handleCancelOrderSelect($chatId, $userId, $text, $data);
                break;
                
            default:
                $this->db->clearUserState($userId);
                $this->showMainMenu($chatId, $userId);
        }
    }
    
    private function handleMainMenu($chatId, $userId, $text) {
        switch ($text) {
            case '📝 Заказать услугу':
                $this->startOrderProcess($chatId, $userId);
                break;
                
            case '❌ Отменить заказ':
                $this->startCancelOrderProcess($chatId, $userId);
                break;
                
            case '📅 Мои заказы':
                $this->showUserOrders($chatId, $userId);
                break;
                
            case '👤 Регистрация':
                $this->startRegistration($chatId, $userId);
                break;
                
            case 'ℹ️ О компании':
                $this->sendCompanyInfo($chatId);
                break;
                
            case '💰 Прайс-лист':
                $this->sendPriceList($chatId);
                break;
                
            case '👨‍💻 Админ':
                if (in_array($userId, $this->adminIds)) {
                    $this->showAdminMenu($chatId);
                } else {
                    $this->bot->sendMessage($chatId, "⛔ У вас нет прав администратора");
                }
                break;
                
            default:
                $this->bot->sendMessage($chatId, 
                    "🤖 Я бот сервиса ДВЕРИ ПРЕМИУМ\n\n" .
                    "Выберите действие из меню ниже:",
                    $this->mainKeyboard($userId)
                );
        }
    }
    
    // ==================== РЕГИСТРАЦИЯ ====================
    
    private function startRegistration($chatId, $userId) {
        $client = $this->db->getClientByTelegramId($userId);
        if ($client) {
            $this->bot->sendMessage($chatId,
                "✅ Вы уже зарегистрированы!\n\n" .
                "Ваши данные:\n" .
                "👤 Имя: {$client['name']}\n" .
                "📞 Телефон: {$client['phone']}" .
                ($client['email'] ? "\n📧 Email: {$client['email']}" : "") .
                ($client['address'] ? "\n📍 Адрес: {$client['address']}" : ""),
                $this->mainKeyboard($userId)
            );
            return;
        }
        
        $this->db->updateUserState($userId, 'registration_name', '{}');
        $this->bot->sendMessage($chatId, 
            "👤 <b>Регистрация</b>\n\nВведите ваше полное имя:",
            $this->keyboard(['🔙 Главное меню'])
        );
    }
    
    private function handleRegistrationName($chatId, $userId, $text, $data) {
        if (empty(trim($text))) {
            $this->bot->sendMessage($chatId, "❌ Имя не может быть пустым. Введите ваше имя:");
            return;
        }
        
        $data['name'] = trim($text);
        $this->db->updateUserState($userId, 'registration_phone', json_encode($data));
        $this->bot->sendMessage($chatId, 
            "📞 Введите ваш номер телефона:\n\n<i>Например: +7 912 345-67-89</i>",
            $this->keyboard(['🔙 Назад'])
        );
    }
    
    private function handleRegistrationPhone($chatId, $userId, $text, $data) {
        // Простая валидация номера телефона
        $phone = preg_replace('/[^0-9+]/', '', $text);
        if (strlen($phone) < 10) {
            $this->bot->sendMessage($chatId, "❌ Неверный формат номера. Введите номер телефона:");
            return;
        }
        
        $data['phone'] = $phone;
        
        // Сохраняем клиента
        $clientId = $this->db->saveClient([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'telegram_id' => $userId
        ]);
        
        if ($clientId) {
            $this->db->clearUserState($userId);
            $this->bot->sendMessage($chatId,
                "🎉 <b>Регистрация завершена!</b>\n\n" .
                "✅ Вы успешно зарегистрированы в системе.\n\n" .
                "📋 <b>Ваши данные:</b>\n" .
                "👤 Имя: {$data['name']}\n" .
                "📞 Телефон: {$data['phone']}\n" .
                "🆔 Ваш ID: $userId\n\n" .
                "Теперь вы можете оформлять заказы на установку и ремонт дверей!",
                $this->mainKeyboard($userId)
            );
            
            logMessage("✅ Новый клиент: {$data['name']} (ID: $clientId)");
        } else {
            $this->bot->sendMessage($chatId, 
                "❌ Ошибка регистрации. Попробуйте позже.",
                $this->mainKeyboard($userId)
            );
        }
    }
    
    // ==================== ОФОРМЛЕНИЕ ЗАКАЗА ====================
    
    private function startOrderProcess($chatId, $userId) {
        $client = $this->db->getClientByTelegramId($userId);
        if (!$client) {
            $this->bot->sendMessage($chatId,
                "📝 Для оформления заказа нужно зарегистрироваться.\n\n" .
                "Нажмите '👤 Регистрация' чтобы продолжить.",
                $this->mainKeyboard($userId)
            );
            return;
        }
        
        $services = $this->db->getServiceTypes(true);
        if (empty($services)) {
            $this->bot->sendMessage($chatId, 
                "❌ В данный момент нет доступных услуг. Попробуйте позже.",
                $this->mainKeyboard($userId)
            );
            return;
        }
        
        $serviceNames = array_column($services, 'name');
        $data = ['client_id' => $client['id']];
        
        $this->db->updateUserState($userId, 'order_service', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "🛠 <b>Выберите услугу:</b>\n\n" .
            "👇 Нажмите на нужную услугу из списка ниже",
            $this->keyboard($serviceNames, true)
        );
    }
    
    private function handleOrderService($chatId, $userId, $text, $data) {
        $services = $this->db->getServiceTypes(true);
        $serviceNames = array_column($services, 'name');
        
        if (!in_array($text, $serviceNames)) {
            $this->bot->sendMessage($chatId, "❌ Пожалуйста, выберите услугу из списка:");
            return;
        }
        
        // Находим ID выбранной услуги
        $serviceId = null;
        foreach ($services as $service) {
            if ($service['name'] === $text) {
                $serviceId = $service['id'];
                $data['service_name'] = $service['name'];
                $data['service_description'] = $service['description'];
                break;
            }
        }
        
        $data['service_type_id'] = $serviceId;
        
        // Получаем типы дверей для этой услуги
        $doors = $this->db->getDoorTypes(true);
        $doorNames = ['🚪 Без specific типа двери'];
        foreach ($doors as $door) {
            $doorNames[] = $door['name'] . ' (' . number_format($door['base_price'], 0, '.', ' ') . ' ₽)';
        }
        
        $this->db->updateUserState($userId, 'order_door_type', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "🚪 <b>Выберите тип двери:</b>\n\n" .
            "💡 <i>Если тип не важен, выберите первый вариант</i>",
            $this->keyboard($doorNames, true)
        );
    }
    
    private function handleOrderDoorType($chatId, $userId, $text, $data) {
        $doors = $this->db->getDoorTypes(true);
        
        if ($text === '🚪 Без specific типа двери') {
            $data['door_type_id'] = null;
            $data['door_name'] = 'Не указан';
            $data['door_price'] = 0;
        } else {
            // Извлекаем название типа двери из текста
            $doorName = trim(explode('(', $text)[0]);
            $doorId = null;
            $doorPrice = 0;
            
            foreach ($doors as $door) {
                if ($door['name'] === $doorName) {
                    $doorId = $door['id'];
                    $doorPrice = $door['base_price'];
                    break;
                }
            }
            
            if (!$doorId) {
                $this->bot->sendMessage($chatId, "❌ Пожалуйста, выберите тип двери из списка:");
                return;
            }
            
            $data['door_type_id'] = $doorId;
            $data['door_name'] = $doorName;
            $data['door_price'] = $doorPrice;
        }
        
        // Получаем доступных мастеров для выбранной услуги
        $masters = $this->db->getMastersByService($data['service_type_id']);
        if (empty($masters)) {
            $this->bot->sendMessage($chatId,
                "❌ В данный момент нет свободных мастеров для этой услуги.\n\n" .
                "Попробуйте позже или выберите другую услугу.",
                $this->mainKeyboard($userId)
            );
            $this->db->clearUserState($userId);
            return;
        }
        
        $masterNames = array_column($masters, 'name');
        $this->db->updateUserState($userId, 'order_master', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "👷 <b>Выберите мастера:</b>\n\n" .
            "👇 Доступные мастера для выбранной услуги",
            $this->keyboard($masterNames, true)
        );
    }
    
    private function handleOrderMaster($chatId, $userId, $text, $data) {
        $masters = $this->db->getMastersByService($data['service_type_id']);
        $masterNames = array_column($masters, 'name');
        
        if (!in_array($text, $masterNames)) {
            $this->bot->sendMessage($chatId, "❌ Пожалуйста, выберите мастера из списка:");
            return;
        }
        
        // Находим ID выбранного мастера
        $masterId = null;
        foreach ($masters as $master) {
            if ($master['name'] === $text) {
                $masterId = $master['id'];
                $data['master_name'] = $master['name'];
                $data['master_phone'] = $master['phone'];
                break;
            }
        }
        
        $data['master_id'] = $masterId;
        
        // Получаем доступные даты
        $dates = $this->getAvailableDates();
        $this->db->updateUserState($userId, 'order_date', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "📅 <b>Выберите дату:</b>\n\n" .
            "👇 Доступные даты для записи",
            $this->keyboard($dates, true)
        );
    }
    
    private function handleOrderDate($chatId, $userId, $text, $data) {
        $availableDates = $this->getAvailableDates();
        
        if (!in_array($text, $availableDates)) {
            $this->bot->sendMessage($chatId, "❌ Пожалуйста, выберите дату из списка:");
            return;
        }
        
        $date = $this->extractDate($text);
        $data['order_date'] = $date;
        
        // Получаем доступное время для выбранного мастера и даты
        $timeSlots = $this->getAvailableSlots($data['master_id'], $date);
        if (empty($timeSlots)) {
            $this->bot->sendMessage($chatId,
                "❌ На выбранную дату нет свободного времени.\n\n" .
                "Пожалуйста, выберите другую дату:",
                $this->keyboard($availableDates, true)
            );
            return;
        }
        
        $this->db->updateUserState($userId, 'order_time', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "⏰ <b>Выберите время:</b>\n\n" .
            "👇 Доступное время на " . $this->formatDate($date),
            $this->keyboard($timeSlots, true)
        );
    }
    
    private function handleOrderTime($chatId, $userId, $text, $data) {
        $availableSlots = $this->getAvailableSlots($data['master_id'], $data['order_date']);
        
        if (!in_array($text, $availableSlots)) {
            $this->bot->sendMessage($chatId, "❌ Пожалуйста, выберите время из списка:");
            return;
        }
        
        $data['order_time'] = $text;
        $this->db->updateUserState($userId, 'order_address', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "📍 <b>Введите адрес:</b>\n\n" .
            "🏠 Укажите полный адрес, где нужно выполнить работу\n\n" .
            "<i>Например: г. Москва, ул. Примерная, д. 10, кв. 25, подъезд 3, этаж 5, код 1234</i>",
            $this->keyboard(['🔙 Назад'])
        );
    }
    
    private function handleOrderAddress($chatId, $userId, $text, $data) {
        if (empty(trim($text)) || strlen(trim($text)) < 10) {
            $this->bot->sendMessage($chatId, 
                "❌ Адрес слишком короткий. Пожалуйста, укажите полный адрес:"
            );
            return;
        }
        
        $data['address'] = trim($text);
        $this->db->updateUserState($userId, 'order_confirm', json_encode($data));
        
        // Рассчитываем примерную стоимость
        $basePrice = $data['door_price'];
        $totalPrice = $basePrice > 0 ? $basePrice : 0;
        
        $message = "✅ <b>Проверьте данные заказа:</b>\n\n";
        $message .= "🛠 <b>Услуга:</b> {$data['service_name']}\n";
        if (!empty($data['service_description'])) {
            $message .= "📝 <b>Описание:</b> {$data['service_description']}\n";
        }
        $message .= "🚪 <b>Тип двери:</b> {$data['door_name']}\n";
        $message .= "👷 <b>Мастер:</b> {$data['master_name']}\n";
        $message .= "📅 <b>Дата:</b> " . $this->formatDate($data['order_date']) . "\n";
        $message .= "⏰ <b>Время:</b> {$data['order_time']}\n";
        $message .= "📍 <b>Адрес:</b> {$data['address']}\n";
        
        if ($totalPrice > 0) {
            $message .= "💰 <b>Примерная стоимость:</b> " . number_format($totalPrice, 0, '.', ' ') . " ₽\n\n";
        } else {
            $message .= "💰 <b>Стоимость:</b> рассчитывается мастером\n\n";
        }
        
        $message .= "✅ <b>Всё верно?</b>";
        
        $this->bot->sendMessage($chatId, $message,
            $this->keyboard(['✅ Подтвердить заказ', '❌ Отменить'], false, true)
        );
    }
    
    private function handleOrderConfirm($chatId, $userId, $text, $data) {
        if ($text === '✅ Подтвердить заказ') {
            // Сохраняем заказ в базу
            $orderData = [
                'client_id' => $data['client_id'],
                'master_id' => $data['master_id'],
                'service_type_id' => $data['service_type_id'],
                'door_type_id' => $data['door_type_id'],
                'address' => $data['address'],
                'order_date' => $data['order_date'],
                'order_time' => $data['order_time'],
                'status' => 'new',
                'total_price' => $data['door_price'] > 0 ? $data['door_price'] : null
            ];
            
            $orderId = $this->db->saveOrder($orderData);
            
            if ($orderId) {
                $this->db->clearUserState($userId);
                
                // Отправляем подтверждение клиенту
                $this->bot->sendMessage($chatId,
                    "🎉 <b>Заказ успешно оформлен!</b>\n\n" .
                    "📋 <b>Детали заказа:</b>\n" .
                    "🆔 <b>Номер заказа:</b> #$orderId\n" .
                    "🛠 <b>Услуга:</b> {$data['service_name']}\n" .
                    "👷 <b>Мастер:</b> {$data['master_name']}\n" .
                    "📅 <b>Дата:</b> " . $this->formatDate($data['order_date']) . "\n" .
                    "⏰ <b>Время:</b> {$data['order_time']}\n" .
                    "📍 <b>Адрес:</b> {$data['address']}\n\n" .
                    "📞 <b>Контакт мастера:</b> {$data['master_phone']}\n\n" .
                    "⏳ <i>Ожидайте подтверждения заказа мастером</i>",
                    $this->mainKeyboard($userId)
                );
                
                // Уведомляем админов
                $this->notifyAdminsAboutNewOrder($orderId, $data);
                
                logMessage("✅ Новый заказ #$orderId от пользователя $userId");
                
            } else {
                $this->bot->sendMessage($chatId,
                    "❌ Ошибка при сохранении заказа. Попробуйте позже.",
                    $this->mainKeyboard($userId)
                );
            }
            
        } elseif ($text === '❌ Отменить') {
            $this->db->clearUserState($userId);
            $this->bot->sendMessage($chatId,
                "❌ Создание заказа отменено.",
                $this->mainKeyboard($userId)
            );
        } else {
            $this->bot->sendMessage($chatId, "❌ Пожалуйста, подтвердите или отмените заказ:");
        }
    }
    
    // ==================== ОТМЕНА ЗАКАЗА ====================
    
    private function startCancelOrderProcess($chatId, $userId) {
        $client = $this->db->getClientByTelegramId($userId);
        if (!$client) {
            $this->bot->sendMessage($chatId, "❌ Сначала нужно зарегистрироваться.");
            return;
        }
        
        $activeOrders = $this->db->getClientActiveOrders($client['id']);
        if (empty($activeOrders)) {
            $this->bot->sendMessage($chatId, 
                "📭 У вас нет активных заказов для отмены.",
                $this->mainKeyboard($userId)
            );
            return;
        }
        
        $orderButtons = [];
        foreach ($activeOrders as $order) {
            $orderButtons[] = "❌ Заказ #{$order['id']} - {$order['service_name']} - " . 
                             $this->formatDate($order['order_date']) . " {$order['order_time']}";
        }
        
        $data = ['client_id' => $client['id']];
        $this->db->updateUserState($userId, 'cancel_order_select', json_encode($data));
        
        $this->bot->sendMessage($chatId,
            "❌ <b>Выберите заказ для отмены:</b>\n\n" .
            "👇 Ваши активные заказы",
            $this->keyboard($orderButtons, true)
        );
    }
    
   private function handleCancelOrderSelect($chatId, $userId, $text, $data) {
    $activeOrders = $this->db->getClientActiveOrders($data['client_id']);
    
    // Добавим логирование для отладки
    logMessage("DEBUG: Активные заказы для клиента {$data['client_id']}: " . count($activeOrders));
    
    // Проверяем, есть ли вообще активные заказы
    if (empty($activeOrders)) {
        $this->bot->sendMessage($chatId,
            "❌ Активных заказов не найдено.",
            $this->mainKeyboard($userId)
        );
        $this->db->clearUserState($userId);
        return;
    }
    
    // Ищем заказ по тексту
    $orderId = null;
    foreach ($activeOrders as $order) {
        $orderPattern = "❌ Заказ #{$order['id']} - {$order['service_name']} - " . 
                       $this->formatDate($order['order_date']) . " {$order['order_time']}";
        
        if ($text === $orderPattern) {
            $orderId = $order['id'];
            $orderToCancel = $order;
            break;
        }
    }
    
    if (!$orderId) {
        // Попробуем альтернативный метод извлечения ID
        if (preg_match('/Заказ #(\d+)/', $text, $matches)) {
            $orderId = $matches[1];
            // Найдем заказ по ID
            foreach ($activeOrders as $order) {
                if ($order['id'] == $orderId) {
                    $orderToCancel = $order;
                    break;
                }
            }
        }
    }
    
    if ($orderId && isset($orderToCancel)) {
        logMessage("DEBUG: Отмена заказа #$orderId пользователем $userId");
        
        // Отменяем заказ
        if ($this->db->updateOrderStatus($orderId, 'cancelled')) {
            $this->db->clearUserState($userId);
            
            $message = "✅ <b>Заказ #$orderId отменён</b>\n\n" .
                      "🛠 Услуга: {$orderToCancel['service_name']}\n" .
                      "📅 Дата: " . $this->formatDate($orderToCancel['order_date']) . "\n" .
                      "⏰ Время: {$orderToCancel['order_time']}";
            
            // Добавляем информацию о мастере, если есть
            if (!empty($orderToCancel['master_name'])) {
                $message .= "\n👷 Мастер: {$orderToCancel['master_name']}";
            }
            
            $message .= "\n\nЕсли это произошло по ошибке, вы можете создать новый заказ.";
            
            $this->bot->sendMessage($chatId, $message, $this->mainKeyboard($userId));
            
            // Уведомляем админов об отмене
            $this->notifyAdminsAboutCancelledOrder($orderId, $orderToCancel);
            
            logMessage("✅ Заказ #$orderId отменён пользователем $userId");
        } else {
            logMessage("❌ Ошибка при отмене заказа #$orderId");
            $this->bot->sendMessage($chatId,
                "❌ Ошибка при отмене заказа. Попробуйте позже.",
                $this->mainKeyboard($userId)
            );
        }
    } else {
        logMessage("❌ Заказ не найден для отмены. Текст: $text");
        $this->bot->sendMessage($chatId, 
            "❌ Заказ не найден. Пожалуйста, выберите заказ из списка:",
            $this->keyboard(array_map(function($order) {
                return "❌ Заказ #{$order['id']} - {$order['service_name']} - " . 
                       $this->formatDate($order['order_date']) . " {$order['order_time']}";
            }, $activeOrders), true)
        );
    }
}
    
    // ==================== ПОКАЗ ЗАКАЗОВ ====================
    
    private function showUserOrders($chatId, $userId) {
        $client = $this->db->getClientByTelegramId($userId);
        if (!$client) {
            $this->bot->sendMessage($chatId,
                "📝 Для просмотра заказов нужно зарегистрироваться.",
                $this->mainKeyboard($userId)
            );
            return;
        }
        
        $orders = $this->db->getClientOrders($client['id']);
        if (empty($orders)) {
            $this->bot->sendMessage($chatId, 
                "📭 У вас пока нет заказов.\n\n" .
                "Нажмите '📝 Заказать услугу' чтобы создать первый заказ!",
                $this->mainKeyboard($userId)
            );
            return;
        }
        
        $message = "📋 <b>Ваши заказы:</b>\n\n";
        
        foreach ($orders as $order) {
            $message .= "🔹 <b>Заказ #{$order['id']}</b>\n";
            $message .= "🛠 Услуга: {$order['service_name']}\n";
            $message .= "📅 Дата: " . $this->formatDate($order['order_date']) . " {$order['order_time']}\n";
            $message .= "👷 Мастер: " . ($order['master_name'] ?: 'не назначен') . "\n";
            $message .= "📮 Статус: {$this->getStatusLabel($order['status'])}\n";
            
            if ($order['total_price'] > 0) {
                $message .= "💰 Сумма: " . number_format($order['total_price'], 0, '.', ' ') . " ₽\n";
            }
            
            $message .= "\n";
        }
        
        $this->bot->sendMessage($chatId, $message, $this->mainKeyboard($userId));
    }
    
    // ==================== АДМИН ПАНЕЛЬ ====================
    
    private function showAdminMenu($chatId) {
        $stats = $this->db->getStats();
        
        $message = "👨‍💻 <b>Панель администратора</b>\n\n";
        $message .= "📊 <b>Статистика:</b>\n";
        $message .= "• Всего заказов: {$stats['total_orders']}\n";
        $message .= "• Новых заказов: {$stats['new_orders']}\n";
        $message .= "• Заказов сегодня: {$stats['today_orders']}\n";
        $message .= "• Всего клиентов: {$stats['total_clients']}\n\n";
        
        $message .= "👇 <b>Выберите действие:</b>";
        
        $this->bot->sendMessage($chatId, $message, $this->adminKeyboard());
    }
    
    // ==================== ИНФОРМАЦИОННЫЕ СООБЩЕНИЯ ====================
    
    private function sendWelcomeMessage($chatId, $userId, $name) {
        $companyName = $this->db->getSetting('company_name', 'ДВЕРИ ПРЕМИУМ');
        
        $this->bot->sendMessage($chatId,
            "🚪 Добро пожаловать в <b>$companyName</b>, $name!\n\n" .
            "🤖 <b>Я ваш помощник по заказу услуг:</b>\n\n" .
            "✅ <b>Установка дверей</b> - профессиональный монтаж\n" .
            "🔧 <b>Ремонт дверей</b> - оперативное устранение неисправностей\n" .
            "🎨 <b>Замена фурнитуры</b> - установка ручек, замков, петель\n" .
            "🔒 <b>Врезка замков</b> - установка и замена замковых систем\n\n" .
            "👇 <b>Выберите действие из меню ниже</b>",
            $this->mainKeyboard($userId)
        );
    }
    
    private function sendHelpMessage($chatId, $userId) {
        $this->bot->sendMessage($chatId,
            "📋 <b>Доступные команды и функции:</b>\n\n" .
            "📝 <b>Заказать услугу</b> - оформление заказа на установку/ремонт\n" .
            "❌ <b>Отменить заказ</b> - отмена активного заказа\n" .
            "📅 <b>Мои заказы</b> - просмотр истории ваших заказов\n" .
            "👤 <b>Регистрация</b> - регистрация в системе\n" .
            "ℹ️ <b>О компании</b> - информация о нашей компании\n" .
            "💰 <b>Прайс-лист</b> - цены на услуги\n\n" .
            "⚡ <b>Быстрые команды:</b>\n" .
            "/start - начать работу\n" .
            "/help - показать эту справку\n" .
            "/admin - панель администратора\n\n" .
            "💡 <i>Используйте меню для удобной навигации</i>",
            $this->mainKeyboard($userId)
        );
    }
    
    private function sendCompanyInfo($chatId) {
        $companyName = $this->db->getSetting('company_name', 'ДВЕРИ ПРЕМИУМ');
        $companyPhone = $this->db->getSetting('company_phone', '+7 (XXX) XXX-XX-XX');
        $companyAddress = $this->db->getSetting('company_address', 'Ваш город, ул. Примерная, д. 1');
        $companyInfo = $this->db->getSetting('company_info', 
            "Профессиональный сервис по установке и ремонту дверей любого типа. " .
            "Работаем с 2010 года. Гарантия качества!"
        );
        $workHours = $this->db->getSetting('work_hours', 'Ежедневно с 8:00 до 20:00');
        
        $this->bot->sendMessage($chatId,
            "🏢 <b>$companyName</b>\n\n" .
            "$companyInfo\n\n" .
            "🕒 <b>Режим работы:</b>\n$workHours\n\n" .
            "📞 <b>Телефон:</b>\n$companyPhone\n\n" .
            "📍 <b>Адрес:</b>\n$companyAddress\n\n" .
            "✅ <b>Наши преимущества:</b>\n" .
            "• 🚀 Быстрый выезд мастера\n" .
            "• 🔧 Профессиональное оборудование\n" .
            "• 💰 Доступные цены\n" .
            "• 🛠 Гарантия на работы\n" .
            "• 👷 Опытные мастера"
        );
    }
    
    private function sendPriceList($chatId) {
        $services = $this->db->getServiceTypes(true);
        $doors = $this->db->getDoorTypes(true);
        
        $message = "💰 <b>Прайс-лист услуг</b>\n\n";
        
        $message .= "🛠 <b>Основные услуги:</b>\n";
        foreach ($services as $service) {
            $message .= "• <b>{$service['name']}</b>";
            if (!empty($service['description'])) {
                $message .= " - {$service['description']}";
            }
            $message .= "\n";
        }
        
        if (!empty($doors)) {
            $message .= "\n🚪 <b>Типы дверей (базовая цена):</b>\n";
            foreach ($doors as $door) {
                $message .= "• <b>{$door['name']}</b> - " . number_format($door['base_price'], 0, '.', ' ') . " ₽\n";
            }
        }
        
        $message .= "\n💡 <i>Точная стоимость рассчитывается индивидуально " .
                   "с учётом сложности работ и материалов</i>\n\n";
        $message .= "📞 <b>Для точного расчёта:</b>\n" .
                   "Оформите заказ или свяжитесь с нами";
        
        $this->bot->sendMessage($chatId, $message);
    }
    
    // ==================== УВЕДОМЛЕНИЯ АДМИНАМ ====================
    
    private function notifyAdminsAboutNewOrder($orderId, $orderData) {
        $message = "🆕 <b>НОВЫЙ ЗАКАЗ #$orderId</b>\n\n";
        $message .= "🛠 <b>Услуга:</b> {$orderData['service_name']}\n";
        $message .= "👷 <b>Мастер:</b> {$orderData['master_name']}\n";
        $message .= "📅 <b>Дата:</b> " . $this->formatDate($orderData['order_date']) . "\n";
        $message .= "⏰ <b>Время:</b> {$orderData['order_time']}\n";
        $message .= "📍 <b>Адрес:</b> {$orderData['address']}\n";
        
        if ($orderData['door_price'] > 0) {
            $message .= "💰 <b>Стоимость:</b> " . number_format($orderData['door_price'], 0, '.', ' ') . " ₽\n";
        }
        
        $this->sendToAdmins($message);
    }
    
    private function notifyAdminsAboutCancelledOrder($orderId, $orderData) {
        $message = "❌ <b>ЗАКАЗ ОТМЕНЕН #$orderId</b>\n\n";
        $message .= "🛠 <b>Услуга:</b> {$orderData['service_name']}\n";
        $message .= "👷 <b>Мастер:</b> {$orderData['master_name']}\n";
        $message .= "📅 <b>Дата:</b> " . $this->formatDate($orderData['order_date']) . "\n";
        $message .= "⏰ <b>Время:</b> {$orderData['order_time']}\n";
        
        $this->sendToAdmins($message);
    }
    
    private function sendToAdmins($message) {
        foreach ($this->adminIds as $adminId) {
            try {
                $this->bot->sendMessage($adminId, $message);
            } catch (Exception $e) {
                logMessage("❌ Ошибка отправки уведомления админу $adminId: " . $e->getMessage());
            }
        }
    }
    
    // ==================== ОСНОВНОЙ ЦИКЛ ====================
    
    public function processUpdate($update) {
        try {
            if (isset($update['message']['text'])) {
                $this->handleMessage($update['message']);
            }
        } catch (Exception $e) {
            logMessage("❌ Ошибка обработки обновления: " . $e->getMessage());
        }
    }
    
    public function run() {
        logMessage("🚀 Бот ДВЕРИ ПРЕМИУМ запущен!");
        logMessage("📊 Админов: " . count($this->adminIds));
        logMessage("⏹️ Для остановки завершите процесс");
        
        savePid();
        
        $offset = 0;
        $errorCount = 0;
        $maxErrors = 10;
        
        while (true) {
            try {
                $updates = $this->bot->getUpdates($offset);
                
                if (!empty($updates['result'])) {
                    foreach ($updates['result'] as $upd) {
                        $this->processUpdate($upd);
                        $offset = $upd['update_id'] + 1;
                    }
                    $errorCount = 0; // Сбрасываем счётчик ошибок при успехе
                }
                
                usleep(500000); // 0.5 сек
                
            } catch (Exception $e) {
                $errorCount++;
                logMessage("❌ Ошибка (попытка $errorCount/$maxErrors): " . $e->getMessage());
                
                if ($errorCount >= $maxErrors) {
                    logMessage("💥 КРИТИЧЕСКАЯ ОШИБКА: Превышено максимальное количество ошибок. Остановка бота.");
                    break;
                }
                
                sleep(5); // Ждём 5 секунд перед повтором
            }
        }
        
        logMessage("🛑 Бот остановлен");
    }
}

// ==================== ЗАПУСК ПРИЛОЖЕНИЯ ====================

try {
    $bot = new DoorServiceBot();
    $bot->run();
} catch (Exception $e) {
    logMessage("💥 ФАТАЛЬНАЯ ОШИБКА: " . $e->getMessage());
    exit(1);
}