<?php
/**
 * Класс для аутентификации
 */
class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function login($username, $password) {
        // Простая аутентификация - в реальном проекте используйте хеширование паролей!
        $validUsers = [
            'admin' => 'admin123',
            'manager' => 'manager123'
        ];
        
        if (isset($validUsers[$username]) && $validUsers[$username] === $password) {
            $_SESSION['user'] = [
                'username' => $username,
                'full_name' => $username === 'admin' ? 'Администратор' : 'Менеджер',
                'role' => $username === 'admin' ? 'admin' : 'manager'
            ];
            return true;
        }
        
        return false;
    }
    
    public function logout() {
        unset($_SESSION['user']);
        session_destroy();
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user']);
    }
    
    public function isAdmin() {
        return $this->isLoggedIn() && $_SESSION['user']['role'] === 'admin';
    }
    
    public function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
}