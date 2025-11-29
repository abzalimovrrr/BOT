<?php
/**
 * Класс для работы с базой данных
 */
class Database {
    private $pdo;
    
    public function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
                DB_USER, 
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Ошибка подключения к БД: " . $e->getMessage());
        }
    }
    
    // ==================== НАСТРОЙКИ ====================
    
    public function setSetting($key, $value) {
        $stmt = $this->pdo->prepare("INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
        return $stmt->execute([$key, $value, $value]);
    }
    
    public function getSetting($key, $default = '') {
        $stmt = $this->pdo->prepare("SELECT value FROM settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : $default;
    }
    
    public function getAllSettings() {
        $stmt = $this->pdo->prepare("SELECT * FROM settings");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    // ==================== СОСТОЯНИЯ ПОЛЬЗОВАТЕЛЕЙ ====================
    
    public function getUserState($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM user_states WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: ['step' => '', 'data' => '{}'];
    }
    
    public function updateUserState($userId, $step, $data) {
        $stmt = $this->pdo->prepare("INSERT INTO user_states (user_id, step, data) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE step = ?, data = ?");
        return $stmt->execute([$userId, $step, $data, $step, $data]);
    }
    
    public function clearUserState($userId) {
        $stmt = $this->pdo->prepare("DELETE FROM user_states WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }
    
    // ==================== КЛИЕНТЫ ====================
    
    public function getClientByTelegramId($telegramId) {
        $stmt = $this->pdo->prepare("SELECT * FROM clients WHERE telegram_id = ?");
        $stmt->execute([$telegramId]);
        return $stmt->fetch();
    }
    
    public function getClients() {
        $stmt = $this->pdo->prepare("
            SELECT c.*, 
                   COUNT(o.id) as total_orders,
                   COALESCE(SUM(o.total_price), 0) as total_spent
            FROM clients c
            LEFT JOIN orders o ON c.id = o.client_id
            GROUP BY c.id
            ORDER BY c.name
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function saveClient($data) {
        if (isset($data['id']) && $data['id']) {
            $stmt = $this->pdo->prepare("
                UPDATE clients SET name = ?, phone = ?, email = ?, address = ?, telegram_id = ? 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['name'], $data['phone'], $data['email'] ?? '', 
                $data['address'] ?? '', $data['telegram_id'] ?? '', $data['id']
            ]);
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO clients (name, phone, email, address, telegram_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['name'], $data['phone'], $data['email'] ?? '', 
                $data['address'] ?? '', $data['telegram_id'] ?? ''
            ]);
            return $this->pdo->lastInsertId();
        }
    }
    
    public function deleteClient($id) {
        $stmt = $this->pdo->prepare("DELETE FROM clients WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // ==================== ЗАКАЗЫ ====================
    
    public function getOrders($status = null) {
        $sql = "
            SELECT o.*, c.name as client_name, c.phone as client_phone,
                   m.name as master_name, s.name as service_name, d.name as door_name
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN masters m ON o.master_id = m.id
            LEFT JOIN service_types s ON o.service_type_id = s.id
            LEFT JOIN door_types d ON o.door_type_id = d.id
        ";
        
        if ($status) {
            $sql .= " WHERE o.status = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$status]);
        } else {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    }
    
    public function getOrdersByDate($date) {
        $stmt = $this->pdo->prepare("
            SELECT o.*, c.name as client_name, c.phone as client_phone,
                   m.name as master_name, s.name as service_name
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN masters m ON o.master_id = m.id
            LEFT JOIN service_types s ON o.service_type_id = s.id
            WHERE o.order_date = ?
            ORDER BY o.order_time
        ");
        $stmt->execute([$date]);
        return $stmt->fetchAll();
    }
    
    public function getClientOrders($clientId) {
        $stmt = $this->pdo->prepare("
            SELECT o.*, s.name as service_name, m.name as master_name
            FROM orders o
            LEFT JOIN service_types s ON o.service_type_id = s.id
            LEFT JOIN masters m ON o.master_id = m.id
            WHERE o.client_id = ?
            ORDER BY o.order_date DESC, o.order_time DESC
        ");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }
    
    public function getClientActiveOrders($clientId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM orders 
            WHERE client_id = ? AND status IN ('new', 'confirmed', 'in_progress')
            ORDER BY order_date, order_time
        ");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }
    
    public function saveOrder($data) {
        if (isset($data['id']) && $data['id']) {
            $stmt = $this->pdo->prepare("
                UPDATE orders SET 
                    client_id = ?, master_id = ?, service_type_id = ?, door_type_id = ?,
                    address = ?, order_date = ?, order_time = ?, status = ?, 
                    total_price = ?, notes = ?
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['client_id'], $data['master_id'], $data['service_type_id'],
                $data['door_type_id'] ?? null, $data['address'], $data['order_date'],
                $data['order_time'], $data['status'], $data['total_price'] ?? null,
                $data['notes'] ?? '', $data['id']
            ]);
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO orders 
                (client_id, master_id, service_type_id, door_type_id, address, 
                 order_date, order_time, status, total_price, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['client_id'], $data['master_id'], $data['service_type_id'],
                $data['door_type_id'] ?? null, $data['address'], $data['order_date'],
                $data['order_time'], $data['status'], $data['total_price'] ?? null,
                $data['notes'] ?? ''
            ]);
            return $this->pdo->lastInsertId();
        }
    }
    
    public function deleteOrder($id) {
        $stmt = $this->pdo->prepare("DELETE FROM orders WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function updateOrderStatus($id, $status) {
        $stmt = $this->pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }
    
    public function getMasterBusySlots($masterId, $date) {
        $stmt = $this->pdo->prepare("
            SELECT order_time FROM orders 
            WHERE master_id = ? AND order_date = ? AND status IN ('new', 'confirmed', 'in_progress')
        ");
        $stmt->execute([$masterId, $date]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    // ==================== МАСТЕРА ====================
    
    public function getMasters($activeOnly = true) {
        $sql = "SELECT * FROM masters";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY name";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getMastersByService($serviceId) {
        $stmt = $this->pdo->prepare("
            SELECT m.* FROM masters m
            INNER JOIN master_services ms ON m.id = ms.master_id
            WHERE ms.service_id = ? AND m.is_active = 1
            ORDER BY m.name
        ");
        $stmt->execute([$serviceId]);
        return $stmt->fetchAll();
    }
    
    public function saveMaster($data) {
        if (isset($data['id']) && $data['id']) {
            $stmt = $this->pdo->prepare("
                UPDATE masters SET name = ?, phone = ?, telegram_id = ?, is_active = ? 
                WHERE id = ?
            ");
            $result = $stmt->execute([
                $data['name'], $data['phone'] ?? '', $data['telegram_id'] ?? '', 
                $data['is_active'] ?? 1, $data['id']
            ]);
            
            // Обновляем услуги мастера
            if ($result && isset($data['services'])) {
                $this->updateMasterServices($data['id'], $data['services']);
            }
            
            return $result;
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO masters (name, phone, telegram_id, is_active) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['name'], $data['phone'] ?? '', $data['telegram_id'] ?? '', 
                $data['is_active'] ?? 1
            ]);
            $masterId = $this->pdo->lastInsertId();
            
            // Добавляем услуги мастера
            if ($masterId && isset($data['services'])) {
                $this->updateMasterServices($masterId, $data['services']);
            }
            
            return $masterId;
        }
    }
    
    private function updateMasterServices($masterId, $services) {
        // Удаляем старые услуги
        $stmt = $this->pdo->prepare("DELETE FROM master_services WHERE master_id = ?");
        $stmt->execute([$masterId]);
        
        // Добавляем новые услуги
        if (!empty($services)) {
            $stmt = $this->pdo->prepare("INSERT INTO master_services (master_id, service_id) VALUES (?, ?)");
            foreach ($services as $serviceId) {
                $stmt->execute([$masterId, $serviceId]);
            }
        }
    }
    
    public function getMasterServices($masterId) {
        $stmt = $this->pdo->prepare("
            SELECT s.* FROM service_types s
            INNER JOIN master_services ms ON s.id = ms.service_id  
            WHERE ms.master_id = ?
        ");
        $stmt->execute([$masterId]);
        return $stmt->fetchAll();
    }
    
    public function deleteMaster($id) {
        $stmt = $this->pdo->prepare("DELETE FROM masters WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // ==================== УСЛУГИ ====================
    
    public function getServiceTypes($activeOnly = true) {
        $sql = "SELECT * FROM service_types";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY name";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function saveServiceType($data) {
        if (isset($data['id']) && $data['id']) {
            $stmt = $this->pdo->prepare("
                UPDATE service_types SET name = ?, description = ?, is_active = ? 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['name'], $data['description'] ?? '', $data['is_active'] ?? 1, $data['id']
            ]);
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO service_types (name, description, is_active) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $data['name'], $data['description'] ?? '', $data['is_active'] ?? 1
            ]);
            return $this->pdo->lastInsertId();
        }
    }
    
    public function deleteServiceType($id) {
        $stmt = $this->pdo->prepare("DELETE FROM service_types WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // ==================== ТИПЫ ДВЕРЕЙ ====================
    
    public function getDoorTypes($activeOnly = true) {
        $sql = "SELECT * FROM door_types";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY name";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function saveDoorType($data) {
        if (isset($data['id']) && $data['id']) {
            $stmt = $this->pdo->prepare("
                UPDATE door_types SET name = ?, base_price = ?, is_active = ? 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['name'], $data['base_price'] ?? 0, $data['is_active'] ?? 1, $data['id']
            ]);
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO door_types (name, base_price, is_active) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $data['name'], $data['base_price'] ?? 0, $data['is_active'] ?? 1
            ]);
            return $this->pdo->lastInsertId();
        }
    }
    
    public function deleteDoorType($id) {
        $stmt = $this->pdo->prepare("DELETE FROM door_types WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // ==================== СТАТИСТИКА ====================
    
    public function getStats() {
        $today = date('Y-m-d');
        
        $stats = [
            'total_orders' => 0,
            'new_orders' => 0,
            'today_orders' => 0,
            'total_clients' => 0,
            'total_masters' => 0
        ];
        
        // Всего заказов
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders");
        $stmt->execute();
        $stats['total_orders'] = $stmt->fetchColumn();
        
        // Новые заказы
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'new'");
        $stmt->execute();
        $stats['new_orders'] = $stmt->fetchColumn();
        
        // Заказов сегодня
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_date = ?");
        $stmt->execute([$today]);
        $stats['today_orders'] = $stmt->fetchColumn();
        
        // Всего клиентов
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM clients");
        $stmt->execute();
        $stats['total_clients'] = $stmt->fetchColumn();
        
        // Всего мастеров
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM masters WHERE is_active = 1");
        $stmt->execute();
        $stats['total_masters'] = $stmt->fetchColumn();
        
        return $stats;
    }
}