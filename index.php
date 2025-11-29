<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'pages.php';

// Инициализация
$db = new Database();
$auth = new Auth();

// Функция для экранирования вывода
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Обработка POST запросов
function handlePostRequest($db, $auth) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    
    $action = $_POST['action'] ?? '';
    $page = $_GET['page'] ?? '';
    
    switch ($page) {
        case 'login':
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            if ($auth->login($username, $password)) {
                $_SESSION['message'] = 'Добро пожаловать!';
                header('Location: index.php');
                exit;
            } else {
                $_SESSION['error'] = 'Неверные данные для входа';
                header('Location: index.php?page=login');
                exit;
            }
            break;
            
        case 'logout':
            $auth->logout();
            header('Location: index.php');
            exit;
            
        case 'orders':
            if ($action === 'save_order') {
                $data = [
                    'id' => $_POST['id'] ?? null,
                    'client_id' => $_POST['client_id'],
                    'master_id' => $_POST['master_id'],
                    'service_type_id' => $_POST['service_type_id'],
                    'door_type_id' => $_POST['door_type_id'] ?: null,
                    'address' => $_POST['address'],
                    'order_date' => $_POST['order_date'],
                    'order_time' => $_POST['order_time'],
                    'status' => $_POST['status'] ?? 'new',
                    'total_price' => $_POST['total_price'] ?? 0,
                    'notes' => $_POST['notes'] ?? ''
                ];
                if ($db->saveOrder($data)) {
                    $_SESSION['message'] = 'Заказ сохранён';
                } else {
                    $_SESSION['error'] = 'Ошибка сохранения заказа';
                }
            } elseif ($action === 'delete_order') {
                $id = $_POST['id'] ?? 0;
                if ($db->deleteOrder($id)) {
                    $_SESSION['message'] = 'Заказ удалён';
                } else {
                    $_SESSION['error'] = 'Ошибка удаления заказа';
                }
            } elseif ($action === 'update_status') {
                $id = $_POST['id'] ?? 0;
                $status = $_POST['status'] ?? 'new';
                if ($db->updateOrderStatus($id, $status)) {
                    $_SESSION['message'] = 'Статус обновлён';
                } else {
                    $_SESSION['error'] = 'Ошибка обновления статуса';
                }
            }
            break;
            
        case 'clients':
            if ($action === 'save_client') {
                $data = [
                    'id' => $_POST['id'] ?? null,
                    'name' => $_POST['name'],
                    'phone' => $_POST['phone'],
                    'email' => $_POST['email'] ?? '',
                    'address' => $_POST['address'] ?? '',
                    'telegram_id' => $_POST['telegram_id'] ?? ''
                ];
                if ($db->saveClient($data)) {
                    $_SESSION['message'] = 'Клиент сохранён';
                } else {
                    $_SESSION['error'] = 'Ошибка сохранения клиента';
                }
            } elseif ($action === 'delete_client') {
                $id = $_POST['id'] ?? 0;
                if ($db->deleteClient($id)) {
                    $_SESSION['message'] = 'Клиент удалён';
                } else {
                    $_SESSION['error'] = 'Ошибка удаления клиента';
                }
            }
            break;
            
        case 'masters':
            if ($action === 'save_master') {
                $data = [
                    'id' => $_POST['id'] ?? null,
                    'name' => $_POST['name'],
                    'phone' => $_POST['phone'] ?? '',
                    'telegram_id' => $_POST['telegram_id'] ?? '',
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                    'services' => $_POST['services'] ?? []
                ];
                if ($db->saveMaster($data)) {
                    $_SESSION['message'] = 'Мастер сохранён';
                } else {
                    $_SESSION['error'] = 'Ошибка сохранения мастера';
                }
            } elseif ($action === 'delete_master') {
                $id = $_POST['id'] ?? 0;
                if ($db->deleteMaster($id)) {
                    $_SESSION['message'] = 'Мастер удалён';
                } else {
                    $_SESSION['error'] = 'Ошибка удаления мастера';
                }
            }
            break;
            
        case 'services':
            if ($action === 'save_service') {
                $data = [
                    'id' => $_POST['id'] ?? null,
                    'name' => $_POST['name'],
                    'description' => $_POST['description'] ?? '',
                    'is_active' => isset($_POST['is_active']) ? 1 : 0
                ];
                if ($db->saveServiceType($data)) {
                    $_SESSION['message'] = 'Услуга сохранена';
                } else {
                    $_SESSION['error'] = 'Ошибка сохранения услуги';
                }
            } elseif ($action === 'delete_service') {
                $id = $_POST['id'] ?? 0;
                if ($db->deleteServiceType($id)) {
                    $_SESSION['message'] = 'Услуга удалена';
                } else {
                    $_SESSION['error'] = 'Ошибка удаления услуги';
                }
            }
            break;
            
        case 'doors':
            if ($action === 'save_door') {
                $data = [
                    'id' => $_POST['id'] ?? null,
                    'name' => $_POST['name'],
                    'base_price' => $_POST['base_price'] ?? 0,
                    'is_active' => isset($_POST['is_active']) ? 1 : 0
                ];
                if ($db->saveDoorType($data)) {
                    $_SESSION['message'] = 'Тип двери сохранён';
                } else {
                    $_SESSION['error'] = 'Ошибка сохранения типа двери';
                }
            } elseif ($action === 'delete_door') {
                $id = $_POST['id'] ?? 0;
                if ($db->deleteDoorType($id)) {
                    $_SESSION['message'] = 'Тип двери удалён';
                } else {
                    $_SESSION['error'] = 'Ошибка удаления типа двери';
                }
            }
            break;
            
        case 'settings':
            if ($action === 'save_settings') {
                $settings = $_POST['settings'] ?? [];
                foreach ($settings as $key => $value) {
                    $db->setSetting($key, $value);
                }
                $_SESSION['message'] = 'Настройки сохранены';
            }
            break;
            
        case 'bot':
            if ($action === 'save_bot_settings') {
                $db->setSetting('telegram_bot_token', $_POST['telegram_bot_token'] ?? '');
                $db->setSetting('telegram_admin_ids', $_POST['telegram_admin_ids'] ?? '');
                $_SESSION['message'] = 'Настройки бота сохранены';
            }
            break;
    }
    
    // Перенаправление для предотвращения повторной отправки формы
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Обработка POST запроса
handlePostRequest($db, $auth);

// Получение текущего пользователя
$currentUser = $auth->getCurrentUser();

// Если пользователь не авторизован, показываем страницу входа
if (!$auth->isLoggedIn()) {
    $page = $_GET['page'] ?? 'login';
    if ($page !== 'login') {
        header('Location: index.php?page=login');
        exit;
    }
}

// Определяем текущую страницу
$page = $_GET['page'] ?? 'dashboard';

// Рендеринг страницы
function renderPage($db, $auth, $page, $currentUser) {
    $companyName = $db->getSetting('company_name', 'ДВЕРИ ПРЕМИУМ');
    $message = $_SESSION['message'] ?? '';
    $error = $_SESSION['error'] ?? '';
    unset($_SESSION['message'], $_SESSION['error']);
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($companyName) ?> - Админ-панель</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
                background: #f5f6fa;
                color: #2c3e50;
                line-height: 1.6;
            }
            
            .header {
                background: white;
                padding: 0 30px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                display: flex;
                justify-content: space-between;
                align-items: center;
                height: 70px;
            }
            
            .header h1 {
                color: #2c3e50;
                font-size: 24px;
            }
            
            .header-right {
                display: flex;
                align-items: center;
                gap: 20px;
            }
            
            .user-info {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .user-avatar {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                background: #3498db;
                color: white;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: bold;
            }
            
            .container {
                display: flex;
                min-height: calc(100vh - 70px);
            }
            
            .sidebar {
                width: 280px;
                background: white;
                box-shadow: 2px 0 10px rgba(0,0,0,0.1);
                padding: 20px 0;
            }
            
            .nav-menu {
                display: flex;
                flex-direction: column;
            }
            
            .nav-section {
                padding: 15px 25px 10px;
                font-size: 12px;
                text-transform: uppercase;
                color: #7f8c8d;
                font-weight: 600;
                letter-spacing: 1px;
            }
            
            .nav-divider {
                height: 1px;
                background: #ecf0f1;
                margin: 10px 0;
            }
            
            .nav-item {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px 25px;
                color: #2c3e50;
                text-decoration: none;
                transition: all 0.3s;
                border-left: 3px solid transparent;
            }
            
            .nav-item:hover {
                background: #f8f9fa;
                color: #3498db;
            }
            
            .nav-item.active {
                background: #3498db;
                color: white;
                border-left-color: #2980b9;
            }
            
            .nav-item .icon {
                font-size: 18px;
                width: 24px;
                text-align: center;
            }
            
            .main {
                flex: 1;
                padding: 30px;
                overflow-y: auto;
            }
            
            .content {
                max-width: 1200px;
            }
            
            .page-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 30px;
                padding-bottom: 15px;
                border-bottom: 2px solid #ecf0f1;
            }
            
            .page-header h2 {
                color: #2c3e50;
                font-size: 28px;
            }
            
            .btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 12px 24px;
                background: #3498db;
                color: white;
                text-decoration: none;
                border: none;
                border-radius: 8px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                transition: all 0.3s;
            }
            
            .btn:hover {
                background: #2980b9;
                transform: translateY(-2px);
            }
            
            .btn-success {
                background: #27ae60;
            }
            
            .btn-success:hover {
                background: #219a52;
            }
            
            .btn-danger {
                background: #e74c3c;
            }
            
            .btn-danger:hover {
                background: #c0392b;
            }
            
            .btn-primary {
                background: #3498db;
            }
            
            .btn-primary:hover {
                background: #2980b9;
            }
            
            .btn-secondary {
                background: #95a5a6;
            }
            
            .btn-secondary:hover {
                background: #7f8c8d;
            }
            
            .btn-sm {
                padding: 8px 16px;
                font-size: 12px;
            }
            
            table {
                width: 100%;
                background: white;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                border-collapse: collapse;
            }
            
            th {
                background: #34495e;
                color: white;
                padding: 15px;
                text-align: left;
                font-weight: 600;
            }
            
            td {
                padding: 15px;
                border-bottom: 1px solid #ecf0f1;
            }
            
            tr:hover {
                background: #f8f9fa;
            }
            
            .stats {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }
            
            .stat-card {
                background: white;
                padding: 25px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                text-align: center;
            }
            
            .stat-card h3 {
                font-size: 36px;
                color: #2c3e50;
                margin-bottom: 8px;
            }
            
            .stat-card p {
                color: #7f8c8d;
                font-size: 14px;
            }
            
            .stat-card.red { border-top: 4px solid #e74c3c; }
            .stat-card.green { border-top: 4px solid #27ae60; }
            .stat-card.purple { border-top: 4px solid #9b59b6; }
            .stat-card.orange { border-top: 4px solid #e67e22; }
            
            .status {
                padding: 6px 12px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 600;
                text-transform: uppercase;
            }
            
            .status-new { background: #ffeaa7; color: #e17055; }
            .status-confirmed { background: #81ecec; color: #00cec9; }
            .status-in_progress { background: #74b9ff; color: #0984e3; }
            .status-completed { background: #55efc4; color: #00b894; }
            .status-cancelled { background: #fab1a0; color: #d63031; }
            
            .badge {
                width: 10px;
                height: 10px;
                border-radius: 50%;
                display: inline-block;
            }
            
            .badge-active { background: #27ae60; }
            .badge-inactive { background: #e74c3c; }
            
            .modal {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                z-index: 1000;
                align-items: center;
                justify-content: center;
            }
            
            .modal.active {
                display: flex;
            }
            
            .modal-content {
                background: white;
                border-radius: 12px;
                width: 90%;
                max-width: 600px;
                max-height: 90vh;
                overflow-y: auto;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            }
            
            .modal-header {
                padding: 20px 25px;
                border-bottom: 1px solid #ecf0f1;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .modal-header h3 {
                color: #2c3e50;
                font-size: 20px;
            }
            
            .modal-close {
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                color: #7f8c8d;
            }
            
            .modal-body {
                padding: 25px;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-group label {
                display: block;
                margin-bottom: 8px;
                font-weight: 600;
                color: #2c3e50;
            }
            
            .form-group input,
            .form-group select,
            .form-group textarea {
                width: 100%;
                padding: 12px;
                border: 2px solid #ecf0f1;
                border-radius: 8px;
                font-size: 14px;
                transition: border-color 0.3s;
            }
            
            .form-group input:focus,
            .form-group select:focus,
            .form-group textarea:focus {
                outline: none;
                border-color: #3498db;
            }
            
            .form-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            
            .checkbox-group {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            
            .checkbox-group label {
                display: flex;
                align-items: center;
                gap: 8px;
                font-weight: normal;
                cursor: pointer;
            }
            
            .message {
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-weight: 600;
            }
            
            .message.success {
                background: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }
            
            .message.error {
                background: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }
            
            .quick-reports {
                background: white;
                padding: 25px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                margin-bottom: 30px;
            }
            
            .quick-reports h3 {
                margin-bottom: 15px;
                color: #2c3e50;
            }
            
            .btns {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }
            
            .login-container {
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }
            
            .login-form {
                background: white;
                padding: 40px;
                border-radius: 12px;
                box-shadow: 0 15px 35px rgba(0,0,0,0.1);
                width: 100%;
                max-width: 400px;
            }
            
            .login-form h2 {
                text-align: center;
                margin-bottom: 30px;
                color: #2c3e50;
            }
        </style>
    </head>
    <body>
        <?php if (!$auth->isLoggedIn()): ?>
            <div class="login-container">
                <div class="login-form">
                    <h2>🚪 ДВЕРИ ПРЕМИУМ</h2>
                    <?php if ($error): ?>
                        <div class="message error"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="post" action="?page=login">
                        <div class="form-group">
                            <label>Логин</label>
                            <input type="text" name="username" required>
                        </div>
                        <div class="form-group">
                            <label>Пароль</label>
                            <input type="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Войти</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="header">
                <h1>🚪 <?= e($companyName) ?></h1>
                <div class="header-right">
                    <div class="user-info">
                        <div class="user-avatar"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></div>
                        <span><?= e($currentUser['full_name'] ?: $currentUser['username']) ?></span>
                    </div>
                    <a href="?page=logout" class="btn btn-secondary">Выход</a>
                </div>
            </div>
            
            <div class="container">
                <div class="sidebar">
                    <div class="nav-menu">
                        <div class="nav-section">Основное</div>
                        <a href="?page=dashboard" class="nav-item <?= $page === 'dashboard' ? 'active' : '' ?>">
                            <span class="icon">📊</span> Главная
                        </a>
                        <a href="?page=orders" class="nav-item <?= $page === 'orders' ? 'active' : '' ?>">
                            <span class="icon">📦</span> Заказы
                        </a>
                        <a href="?page=clients" class="nav-item <?= $page === 'clients' ? 'active' : '' ?>">
                            <span class="icon">👥</span> Клиенты
                        </a>
                        
                        <div class="nav-divider"></div>
                        <div class="nav-section">Справочники</div>
                        <a href="?page=masters" class="nav-item <?= $page === 'masters' ? 'active' : '' ?>">
                            <span class="icon">👷</span> Мастера
                        </a>
                        <a href="?page=services" class="nav-item <?= $page === 'services' ? 'active' : '' ?>">
                            <span class="icon">🛠</span> Услуги
                        </a>
                        <a href="?page=doors" class="nav-item <?= $page === 'doors' ? 'active' : '' ?>">
                            <span class="icon">🚪</span> Типы дверей
                        </a>
                        
                        <div class="nav-divider"></div>
                        <div class="nav-section">Telegram</div>
                        <a href="?page=bot" class="nav-item <?= $page === 'bot' ? 'active' : '' ?>">
                            <span class="icon">🤖</span> Управление ботом
                        </a>
                        
                        <div class="nav-divider"></div>
                        <div class="nav-section">Отчёты</div>
                        <a href="reports.php" class="nav-item" style="color: #e74c3c;">
                            <span class="icon">📋</span> Отчёты для налоговой
                        </a>
                        
                        <div class="nav-divider"></div>
                        <div class="nav-section">Система</div>
                        <a href="?page=settings" class="nav-item <?= $page === 'settings' ? 'active' : '' ?>">
                            <span class="icon">⚙️</span> Настройки
                        </a>
                    </div>
                </div>
                
                <div class="main">
                    <?php if ($message): ?>
                        <div class="message success">✅ <?= e($message) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="message error">❌ <?= e($error) ?></div>
                    <?php endif; ?>
                    
                    <div class="content">
                        <?php
                        switch ($page) {
                            case 'dashboard': renderDashboard($db); break;
                            case 'orders': renderOrders($db); break;
                            case 'clients': renderClients($db); break;
                            case 'masters': renderMasters($db); break;
                            case 'services': renderServices($db); break;
                            case 'doors': renderDoors($db); break;
                            case 'bot': renderBotManagement($db); break;
                            case 'settings': renderSettings($db); break;
                            default: renderDashboard($db);
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <script>
                function openModal(id) { 
                    document.getElementById(id).classList.add('active'); 
                }
                function closeModal(id) { 
                    document.getElementById(id).classList.remove('active'); 
                }
                function confirmDelete(form) { 
                    return confirm('Удалить эту запись?'); 
                }
                function editItem(modalId, data) {
                    openModal(modalId);
                    Object.keys(data).forEach(key => {
                        const el = document.querySelector('#' + modalId + ' [name="' + key + '"]');
                        if (el) {
                            if (el.type === 'checkbox') {
                                el.checked = data[key] == 1;
                            } else {
                                el.value = data[key] || '';
                            }
                        }
                    });
                }
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.addEventListener('click', (e) => {
                        if (e.target === modal) {
                            modal.classList.remove('active');
                        }
                    });
                });
            </script>
        <?php endif; ?>
    </body>
    </html>
    <?php
}

// Рендерим страницу
renderPage($db, $auth, $page, $currentUser);