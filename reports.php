<?php
/**
 * Система отчётов для налоговой и ведения работ
 */

session_start();
require_once 'config.php';
require_once 'Database.php';

// Проверка авторизации
if (empty($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$db = new Database();

$reportType = $_GET['type'] ?? 'full';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$format = $_GET['format'] ?? 'html';

// Получение данных для отчёта
function getReportData($db, $dateFrom, $dateTo) {
    $pdo = getDB();
    $data = [];
    
    // Общая статистика заказов
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
            SUM(CASE WHEN status IN ('new', 'confirmed', 'in_progress') THEN 1 ELSE 0 END) as active_orders,
            SUM(CASE WHEN status = 'completed' THEN total_price ELSE 0 END) as total_revenue,
            AVG(CASE WHEN status = 'completed' THEN total_price ELSE NULL END) as avg_order_value
        FROM orders 
        WHERE order_date BETWEEN ? AND ?
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['summary'] = $stmt->fetch();
    
    // Детальный список заказов
    $stmt = $pdo->prepare("
        SELECT 
            o.id,
            o.order_date,
            o.order_time,
            o.status,
            o.total_price,
            o.address,
            o.notes,
            o.created_at,
            o.updated_at,
            c.name as client_name,
            c.phone as client_phone,
            c.address as client_address,
            m.name as master_name,
            m.phone as master_phone,
            st.name as service_name,
            dt.name as door_type,
            dt.base_price as door_base_price
        FROM orders o
        LEFT JOIN clients c ON o.client_id = c.id
        LEFT JOIN masters m ON o.master_id = m.id
        LEFT JOIN service_types st ON o.service_type_id = st.id
        LEFT JOIN door_types dt ON o.door_type_id = dt.id
        WHERE o.order_date BETWEEN ? AND ?
        ORDER BY o.order_date DESC, o.order_time DESC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['orders'] = $stmt->fetchAll();
    
    // Статистика по услугам
    $stmt = $pdo->prepare("
        SELECT 
            st.name as service_name,
            COUNT(*) as order_count,
            SUM(CASE WHEN o.status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN o.status = 'completed' THEN o.total_price ELSE 0 END) as revenue
        FROM orders o
        LEFT JOIN service_types st ON o.service_type_id = st.id
        WHERE o.order_date BETWEEN ? AND ?
        GROUP BY o.service_type_id, st.name
        ORDER BY order_count DESC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['by_service'] = $stmt->fetchAll();
    
    // Статистика по мастерам
    $stmt = $pdo->prepare("
        SELECT 
            m.name as master_name,
            m.phone as master_phone,
            COUNT(*) as order_count,
            SUM(CASE WHEN o.status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN o.status = 'completed' THEN o.total_price ELSE 0 END) as revenue
        FROM orders o
        LEFT JOIN masters m ON o.master_id = m.id
        WHERE o.order_date BETWEEN ? AND ?
        GROUP BY o.master_id, m.name, m.phone
        ORDER BY completed_count DESC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['by_master'] = $stmt->fetchAll();
    
    // Статистика по дням
    $stmt = $pdo->prepare("
        SELECT 
            order_date,
            COUNT(*) as order_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN status = 'completed' THEN total_price ELSE 0 END) as revenue
        FROM orders 
        WHERE order_date BETWEEN ? AND ?
        GROUP BY order_date
        ORDER BY order_date
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['by_day'] = $stmt->fetchAll();
    
    // Статистика по типам дверей
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(dt.name, 'Не указан') as door_type,
            COUNT(*) as order_count,
            SUM(CASE WHEN o.status = 'completed' THEN o.total_price ELSE 0 END) as revenue
        FROM orders o
        LEFT JOIN door_types dt ON o.door_type_id = dt.id
        WHERE o.order_date BETWEEN ? AND ?
        GROUP BY o.door_type_id, dt.name
        ORDER BY order_count DESC
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['by_door_type'] = $stmt->fetchAll();
    
    // Новые клиенты за период
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as new_clients
        FROM clients 
        WHERE DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['new_clients'] = $stmt->fetch()['new_clients'];
    
    // Статистика по статусам
    $stmt = $pdo->prepare("
        SELECT 
            status,
            COUNT(*) as count,
            SUM(total_price) as total
        FROM orders 
        WHERE order_date BETWEEN ? AND ?
        GROUP BY status
    ");
    $stmt->execute([$dateFrom, $dateTo]);
    $data['by_status'] = $stmt->fetchAll();
    
    return $data;
}

$reportData = getReportData($db, $dateFrom, $dateTo);
$companyName = $db->getSetting('company_name') ?: 'ДВЕРИ ПРЕМИУМ';

// Экспорт в CSV
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report_' . $dateFrom . '_' . $dateTo . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM для Excel
    
    // Заголовок
    fputcsv($output, ['ОТЧЁТ ПО ДЕЯТЕЛЬНОСТИ КОМПАНИИ'], ';');
    fputcsv($output, [$companyName], ';');
    fputcsv($output, ['Период: ' . $dateFrom . ' - ' . $dateTo], ';');
    fputcsv($output, ['Дата формирования: ' . date('Y-m-d H:i:s')], ';');
    fputcsv($output, [], ';');
    
    // Сводка
    fputcsv($output, ['СВОДНАЯ ИНФОРМАЦИЯ'], ';');
    fputcsv($output, ['Всего заказов', $reportData['summary']['total_orders']], ';');
    fputcsv($output, ['Выполнено', $reportData['summary']['completed_orders']], ';');
    fputcsv($output, ['Отменено', $reportData['summary']['cancelled_orders']], ';');
    fputcsv($output, ['В работе', $reportData['summary']['active_orders']], ';');
    fputcsv($output, ['Общая выручка (₽)', number_format($reportData['summary']['total_revenue'] ?? 0, 2, '.', '')], ';');
    fputcsv($output, ['Средний чек (₽)', number_format($reportData['summary']['avg_order_value'] ?? 0, 2, '.', '')], ';');
    fputcsv($output, ['Новых клиентов', $reportData['new_clients']], ';');
    fputcsv($output, [], ';');
    
    // Детальный список заказов
    fputcsv($output, ['ДЕТАЛЬНЫЙ СПИСОК ЗАКАЗОВ'], ';');
    fputcsv($output, ['№', 'Дата', 'Время', 'Клиент', 'Телефон', 'Адрес', 'Услуга', 'Тип двери', 'Мастер', 'Статус', 'Сумма (₽)', 'Примечания'], ';');
    
    foreach ($reportData['orders'] as $o) {
        fputcsv($output, [
            $o['id'],
            $o['order_date'],
            $o['order_time'],
            $o['client_name'],
            $o['client_phone'],
            $o['address'],
            $o['service_name'],
            $o['door_type'] ?? '-',
            $o['master_name'],
            getStatusName($o['status']),
            number_format($o['total_price'] ?? 0, 2, '.', ''),
            $o['notes'] ?? ''
        ], ';');
    }
    
    fputcsv($output, [], ';');
    
    // По услугам
    fputcsv($output, ['СТАТИСТИКА ПО УСЛУГАМ'], ';');
    fputcsv($output, ['Услуга', 'Всего заказов', 'Выполнено', 'Выручка (₽)'], ';');
    foreach ($reportData['by_service'] as $s) {
        fputcsv($output, [$s['service_name'], $s['order_count'], $s['completed_count'], number_format($s['revenue'] ?? 0, 2, '.', '')], ';');
    }
    
    fputcsv($output, [], ';');
    
    // По мастерам
    fputcsv($output, ['СТАТИСТИКА ПО МАСТЕРАМ'], ';');
    fputcsv($output, ['Мастер', 'Телефон', 'Всего заказов', 'Выполнено', 'Выручка (₽)'], ';');
    foreach ($reportData['by_master'] as $m) {
        fputcsv($output, [$m['master_name'], $m['master_phone'], $m['order_count'], $m['completed_count'], number_format($m['revenue'] ?? 0, 2, '.', '')], ';');
    }
    
    fclose($output);
    exit;
}

// Экспорт в PDF (простой HTML для печати)
if ($format === 'pdf') {
    // Устанавливаем заголовки для печати
    $isPrint = true;
}

function getStatusName($status) {
    $names = [
        'new' => 'Новый',
        'confirmed' => 'Подтверждён',
        'in_progress' => 'В работе',
        'completed' => 'Выполнен',
        'cancelled' => 'Отменён'
    ];
    return $names[$status] ?? $status;
}

function formatMoney($amount) {
    return number_format($amount ?? 0, 2, ',', ' ') . ' ₽';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отчёт - <?= $companyName ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.4; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        .no-print { margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px; }
        .no-print form { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
        .no-print .form-group { display: flex; flex-direction: column; }
        .no-print label { font-size: 12px; margin-bottom: 5px; color: #666; }
        .no-print input, .no-print select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; }
        .no-print .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .no-print .btn-primary { background: #3498db; color: white; }
        .no-print .btn-success { background: #27ae60; color: white; }
        .no-print .btn-secondary { background: #95a5a6; color: white; }
        
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .header h1 { font-size: 18pt; margin-bottom: 10px; }
        .header .company { font-size: 14pt; font-weight: bold; }
        .header .period { font-size: 12pt; color: #666; margin-top: 10px; }
        .header .generated { font-size: 10pt; color: #999; }
        
        .section { margin-bottom: 30px; page-break-inside: avoid; }
        .section h2 { font-size: 14pt; border-bottom: 1px solid #333; padding-bottom: 5px; margin-bottom: 15px; }
        .section h3 { font-size: 12pt; margin: 15px 0 10px; }
        
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
        .summary-item { background: #f8f9fa; padding: 15px; text-align: center; border: 1px solid #ddd; }
        .summary-item .value { font-size: 24pt; font-weight: bold; color: #2c3e50; }
        .summary-item .label { font-size: 10pt; color: #666; margin-top: 5px; }
        
        table { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 15px; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        tr:nth-child(even) { background: #fafafa; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .totals-row { font-weight: bold; background: #e8e8e8 !important; }
        
        .status { padding: 2px 6px; border-radius: 3px; font-size: 9pt; }
        .status-new { background: #fff3cd; }
        .status-confirmed { background: #cce5ff; }
        .status-in_progress { background: #d4edda; }
        .status-completed { background: #d1ecf1; }
        .status-cancelled { background: #f8d7da; }
        
        .signature-block { margin-top: 50px; display: flex; justify-content: space-between; }
        .signature { width: 45%; }
        .signature-line { border-bottom: 1px solid #333; margin-top: 40px; }
        .signature-label { font-size: 10pt; color: #666; margin-top: 5px; }
        
        .stamp-area { text-align: center; margin-top: 30px; padding: 20px; border: 1px dashed #999; color: #999; font-size: 10pt; }
        
        @media print {
            body { padding: 0; background: white; }
            .container { box-shadow: none; padding: 0; }
            .no-print { display: none !important; }
            .section { page-break-inside: avoid; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; }
        }
        
        @media screen and (max-width: 768px) {
            .summary-grid { grid-template-columns: repeat(2, 1fr); }
            table { font-size: 9pt; }
            th, td { padding: 4px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Панель управления (не печатается) -->
        <div class="no-print">
            <form method="get">
                <div class="form-group">
                    <label>Дата с</label>
                    <input type="date" name="date_from" value="<?= $dateFrom ?>">
                </div>
                <div class="form-group">
                    <label>Дата по</label>
                    <input type="date" name="date_to" value="<?= $dateTo ?>">
                </div>
                <button type="submit" class="btn btn-primary">📊 Сформировать</button>
                <a href="?date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&format=csv" class="btn btn-success">📥 Скачать CSV</a>
                <button type="button" onclick="window.print()" class="btn btn-secondary">🖨️ Печать / PDF</button>
                <a href="index.php" class="btn btn-secondary">← Назад</a>
            </form>
        </div>
        
        <!-- Заголовок отчёта -->
        <div class="header">
            <h1>ОТЧЁТ О ДЕЯТЕЛЬНОСТИ ПРЕДПРИЯТИЯ</h1>
            <div class="company"><?= htmlspecialchars($companyName) ?></div>
            <div class="period">Отчётный период: <?= $dateFrom ?> — <?= $dateTo ?></div>
            <div class="generated">Дата формирования: <?= date('d.m.Y H:i:s') ?></div>
        </div>
        
        <!-- Сводная информация -->
        <div class="section">
            <h2>1. СВОДНАЯ ИНФОРМАЦИЯ</h2>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="value"><?= $reportData['summary']['total_orders'] ?? 0 ?></div>
                    <div class="label">Всего заказов</div>
                </div>
                <div class="summary-item">
                    <div class="value"><?= $reportData['summary']['completed_orders'] ?? 0 ?></div>
                    <div class="label">Выполнено</div>
                </div>
                <div class="summary-item">
                    <div class="value"><?= formatMoney($reportData['summary']['total_revenue']) ?></div>
                    <div class="label">Общая выручка</div>
                </div>
                <div class="summary-item">
                    <div class="value"><?= $reportData['new_clients'] ?? 0 ?></div>
                    <div class="label">Новых клиентов</div>
                </div>
            </div>
            
            <table>
                <tr>
                    <th>Показатель</th>
                    <th class="text-right">Значение</th>
                </tr>
                <tr>
                    <td>Всего заказов за период</td>
                    <td class="text-right"><?= $reportData['summary']['total_orders'] ?? 0 ?></td>
                </tr>
                <tr>
                    <td>Выполненных заказов</td>
                    <td class="text-right"><?= $reportData['summary']['completed_orders'] ?? 0 ?></td>
                </tr>
                <tr>
                    <td>Отменённых заказов</td>
                    <td class="text-right"><?= $reportData['summary']['cancelled_orders'] ?? 0 ?></td>
                </tr>
                <tr>
                    <td>Заказов в работе</td>
                    <td class="text-right"><?= $reportData['summary']['active_orders'] ?? 0 ?></td>
                </tr>
                <tr class="totals-row">
                    <td>Общая выручка</td>
                    <td class="text-right"><?= formatMoney($reportData['summary']['total_revenue']) ?></td>
                </tr>
                <tr>
                    <td>Средний чек</td>
                    <td class="text-right"><?= formatMoney($reportData['summary']['avg_order_value']) ?></td>
                </tr>
                <tr>
                    <td>Новых клиентов за период</td>
                    <td class="text-right"><?= $reportData['new_clients'] ?? 0 ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Статистика по статусам -->
        <div class="section">
            <h2>2. РАСПРЕДЕЛЕНИЕ ПО СТАТУСАМ</h2>
            <table>
                <tr>
                    <th>Статус</th>
                    <th class="text-right">Количество</th>
                    <th class="text-right">Сумма</th>
                </tr>
                <?php foreach ($reportData['by_status'] as $s): ?>
                <tr>
                    <td><span class="status status-<?= $s['status'] ?>"><?= getStatusName($s['status']) ?></span></td>
                    <td class="text-right"><?= $s['count'] ?></td>
                    <td class="text-right"><?= formatMoney($s['total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- Статистика по услугам -->
        <div class="section">
            <h2>3. СТАТИСТИКА ПО ВИДАМ УСЛУГ</h2>
            <table>
                <tr>
                    <th>Вид услуги</th>
                    <th class="text-right">Всего заказов</th>
                    <th class="text-right">Выполнено</th>
                    <th class="text-right">Выручка</th>
                </tr>
                <?php 
                $totalOrders = 0;
                $totalCompleted = 0;
                $totalRevenue = 0;
                foreach ($reportData['by_service'] as $s): 
                    $totalOrders += $s['order_count'];
                    $totalCompleted += $s['completed_count'];
                    $totalRevenue += $s['revenue'];
                ?>
                <tr>
                    <td><?= htmlspecialchars($s['service_name']) ?></td>
                    <td class="text-right"><?= $s['order_count'] ?></td>
                    <td class="text-right"><?= $s['completed_count'] ?></td>
                    <td class="text-right"><?= formatMoney($s['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="totals-row">
                    <td>ИТОГО</td>
                    <td class="text-right"><?= $totalOrders ?></td>
                    <td class="text-right"><?= $totalCompleted ?></td>
                    <td class="text-right"><?= formatMoney($totalRevenue) ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Статистика по мастерам -->
        <div class="section">
            <h2>4. СТАТИСТИКА ПО МАСТЕРАМ</h2>
            <table>
                <tr>
                    <th>Мастер</th>
                    <th>Телефон</th>
                    <th class="text-right">Всего заказов</th>
                    <th class="text-right">Выполнено</th>
                    <th class="text-right">Выручка</th>
                </tr>
                <?php foreach ($reportData['by_master'] as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['master_name']) ?></td>
                    <td><?= htmlspecialchars($m['master_phone']) ?></td>
                    <td class="text-right"><?= $m['order_count'] ?></td>
                    <td class="text-right"><?= $m['completed_count'] ?></td>
                    <td class="text-right"><?= formatMoney($m['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- Статистика по типам дверей -->
        <div class="section">
            <h2>5. СТАТИСТИКА ПО ТИПАМ ДВЕРЕЙ</h2>
            <table>
                <tr>
                    <th>Тип двери</th>
                    <th class="text-right">Количество заказов</th>
                    <th class="text-right">Выручка</th>
                </tr>
                <?php foreach ($reportData['by_door_type'] as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['door_type']) ?></td>
                    <td class="text-right"><?= $d['order_count'] ?></td>
                    <td class="text-right"><?= formatMoney($d['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- Статистика по дням -->
        <div class="section">
            <h2>6. ЕЖЕДНЕВНАЯ СТАТИСТИКА</h2>
            <table>
                <tr>
                    <th>Дата</th>
                    <th class="text-right">Заказов</th>
                    <th class="text-right">Выполнено</th>
                    <th class="text-right">Выручка</th>
                </tr>
                <?php foreach ($reportData['by_day'] as $d): ?>
                <tr>
                    <td><?= $d['order_date'] ?></td>
                    <td class="text-right"><?= $d['order_count'] ?></td>
                    <td class="text-right"><?= $d['completed_count'] ?></td>
                    <td class="text-right"><?= formatMoney($d['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- Детальный реестр заказов -->
        <div class="section">
            <h2>7. ДЕТАЛЬНЫЙ РЕЕСТР ЗАКАЗОВ</h2>
            <table>
                <tr>
                    <th>№</th>
                    <th>Дата</th>
                    <th>Время</th>
                    <th>Клиент</th>
                    <th>Телефон</th>
                    <th>Услуга</th>
                    <th>Тип двери</th>
                    <th>Мастер</th>
                    <th>Адрес</th>
                    <th>Статус</th>
                    <th class="text-right">Сумма</th>
                </tr>
                <?php foreach ($reportData['orders'] as $o): ?>
                <tr>
                    <td><?= $o['id'] ?></td>
                    <td><?= $o['order_date'] ?></td>
                    <td><?= $o['order_time'] ?></td>
                    <td><?= htmlspecialchars($o['client_name']) ?></td>
                    <td><?= htmlspecialchars($o['client_phone']) ?></td>
                    <td><?= htmlspecialchars($o['service_name']) ?></td>
                    <td><?= htmlspecialchars($o['door_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($o['master_name']) ?></td>
                    <td><small><?= htmlspecialchars($o['address']) ?></small></td>
                    <td><span class="status status-<?= $o['status'] ?>"><?= getStatusName($o['status']) ?></span></td>
                    <td class="text-right"><?= formatMoney($o['total_price']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="totals-row">
                    <td colspan="10">ИТОГО по выполненным заказам</td>
                    <td class="text-right"><?= formatMoney($reportData['summary']['total_revenue']) ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Блок подписей -->
        <div class="signature-block">
            <div class="signature">
                <div class="signature-line"></div>
                <div class="signature-label">Руководитель / ФИО / Подпись</div>
            </div>
            <div class="signature">
                <div class="signature-line"></div>
                <div class="signature-label">Главный бухгалтер / ФИО / Подпись</div>
            </div>
        </div>
        
        <div class="stamp-area">
            М.П.<br>
            (место для печати)
        </div>
        
        <!-- Примечания -->
        <div class="section" style="margin-top: 30px; font-size: 10pt; color: #666;">
            <p><strong>Примечания:</strong></p>
            <p>1. Данный отчёт сформирован автоматически на основании данных информационной системы.</p>
            <p>2. Все суммы указаны в рублях РФ.</p>
            <p>3. Отчёт предназначен для внутреннего использования и предоставления в контролирующие органы.</p>
            <p>4. Статус "Выполнен" означает полное завершение работ и получение оплаты.</p>
        </div>
    </div>
</body>
</html>