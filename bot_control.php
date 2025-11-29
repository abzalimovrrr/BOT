<?php
/**
 * Контроллер управления Telegram ботом
 */

// Включаем буферизацию вывода
ob_start();

session_start();
require_once 'config.php';
require_once 'Auth.php';

// Проверка авторизации
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    // Очищаем любой возможный вывод
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Доступ запрещён']);
    exit;
}

$action = $_POST['action'] ?? '';
$pidFile = __DIR__ . '/bot.pid';
$logFile = __DIR__ . '/bot.log';

function getBotStatus() {
    global $pidFile;
    
    if (!file_exists($pidFile)) {
        return ['running' => false, 'pid' => null];
    }
    
    $pid = (int)file_get_contents($pidFile);
    
    // Проверяем, запущен ли процесс
    if (PHP_OS_FAMILY === 'Windows') {
        $output = shell_exec("tasklist /FI \"PID eq $pid\" 2>NUL");
        $running = strpos($output, (string)$pid) !== false;
    } else {
        $running = file_exists("/proc/$pid");
    }
    
    if (!$running && file_exists($pidFile)) {
        unlink($pidFile);
        return ['running' => false, 'pid' => null];
    }
    
    return ['running' => $running, 'pid' => $pid];
}

function startBot() {
    global $pidFile, $logFile;
    
    $status = getBotStatus();
    if ($status['running']) {
        return ['success' => false, 'message' => 'Бот уже запущен (PID: ' . $status['pid'] . ')'];
    }
    
    $botScript = __DIR__ . '/bot.php';
    
    if (PHP_OS_FAMILY === 'Windows') {
        // Windows
        $command = "start /B php \"$botScript\" > \"$logFile\" 2>&1";
        pclose(popen($command, 'r'));
        
        // Ждём немного и получаем PID
        sleep(1);
        $output = shell_exec('wmic process where "commandline like \'%bot.php%\'" get processid');
        preg_match('/\d+/', $output, $matches);
        $pid = $matches[0] ?? null;
    } else {
        // Linux/Unix
        $command = "php \"$botScript\" > \"$logFile\" 2>&1 & echo $!";
        $pid = (int)shell_exec($command);
    }
    
    if ($pid) {
        file_put_contents($pidFile, $pid);
        return ['success' => true, 'message' => 'Бот успешно запущен (PID: ' . $pid . ')', 'pid' => $pid];
    }
    
    return ['success' => false, 'message' => 'Не удалось запустить бота'];
}

function stopBot() {
    global $pidFile;
    
    $status = getBotStatus();
    if (!$status['running']) {
        return ['success' => false, 'message' => 'Бот не запущен'];
    }
    
    $pid = $status['pid'];
    
    if (PHP_OS_FAMILY === 'Windows') {
        shell_exec("taskkill /PID $pid /F 2>NUL");
    } else {
        shell_exec("kill -9 $pid 2>/dev/null");
    }
    
    // Ждём остановки
    sleep(1);
    
    if (file_exists($pidFile)) {
        unlink($pidFile);
    }
    
    // Проверяем, что процесс действительно остановлен
    $newStatus = getBotStatus();
    if ($newStatus['running']) {
        return ['success' => false, 'message' => 'Не удалось остановить бота'];
    }
    
    return ['success' => true, 'message' => 'Бот успешно остановлен'];
}

function restartBot() {
    $stopResult = stopBot();
    sleep(1);
    return startBot();
}

function getBotLogs($lines = 50) {
    global $logFile;
    
    if (!file_exists($logFile)) {
        return '';
    }
    
    $content = file_get_contents($logFile);
    $logLines = explode("\n", $content);
    $logLines = array_slice($logLines, -$lines);
    
    return implode("\n", $logLines);
}

// Очищаем буфер на случай любых случайных выводов
ob_clean();

// Устанавливаем заголовок JSON
header('Content-Type: application/json; charset=utf-8');

// Обработка действий
switch ($action) {
    case 'status':
        $status = getBotStatus();
        echo json_encode([
            'success' => true,
            'running' => $status['running'],
            'pid' => $status['pid'],
            'message' => $status['running'] 
                ? 'Бот работает (PID: ' . $status['pid'] . ')' 
                : 'Бот остановлен'
        ]);
        break;
        
    case 'start':
        $result = startBot();
        echo json_encode($result);
        break;
        
    case 'stop':
        $result = stopBot();
        echo json_encode($result);
        break;
        
    case 'restart':
        $result = restartBot();
        echo json_encode($result);
        break;
        
    case 'logs':
        $lines = (int)($_POST['lines'] ?? 50);
        echo json_encode([
            'success' => true,
            'logs' => getBotLogs($lines)
        ]);
        break;
        
    case 'clear_logs':
        global $logFile;
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
        }
        echo json_encode(['success' => true, 'message' => 'Логи очищены']);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
}

// Завершаем выполнение
exit;