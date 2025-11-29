<?php
/**
 * Функции рендеринга страниц админ-панели
 */

function getStatusLabel($status) {
    $labels = array(
        'new' => 'Новый',
        'confirmed' => 'Подтверждён',
        'in_progress' => 'В работе',
        'completed' => 'Завершён',
        'cancelled' => 'Отменён'
    );
    if (isset($labels[$status])) {
        return $labels[$status];
    }
    return $status;
}

function renderDashboard($db) {
    $stats = $db->getStats();
    $todayOrders = $db->getOrdersByDate(date('Y-m-d'));
    ?>
    <div class="page-header">
        <h2>📊 Панель управления</h2>
        <span>Сегодня: <?php echo date('d.m.Y'); ?></span>
    </div>
    
    <div class="stats">
        <div class="stat-card">
            <h3><?php echo $stats['total_orders']; ?></h3>
            <p>Всего заказов</p>
        </div>
        <div class="stat-card red">
            <h3><?php echo $stats['new_orders']; ?></h3>
            <p>Новых заказов</p>
        </div>
        <div class="stat-card green">
            <h3><?php echo $stats['today_orders']; ?></h3>
            <p>Заказов сегодня</p>
        </div>
        <div class="stat-card purple">
            <h3><?php echo $stats['total_clients']; ?></h3>
            <p>Клиентов</p>
        </div>
        <div class="stat-card orange">
            <h3><?php echo $stats['total_masters']; ?></h3>
            <p>Мастеров</p>
        </div>
    </div>
    
    <div class="quick-reports">
        <h3>📋 Быстрые отчёты</h3>
        <div class="btns">
            <a href="reports.php?date_from=<?php echo date('Y-m-01'); ?>&date_to=<?php echo date('Y-m-d'); ?>" class="btn btn-primary">📊 За месяц</a>
            <a href="reports.php?date_from=<?php echo date('Y-m-d', strtotime('-7 days')); ?>&date_to=<?php echo date('Y-m-d'); ?>" class="btn btn-primary">📊 За неделю</a>
            <a href="reports.php?date_from=<?php echo date('Y-01-01'); ?>&date_to=<?php echo date('Y-m-d'); ?>" class="btn btn-success">📊 За год</a>
            <a href="reports.php?date_from=<?php echo date('Y-m-01'); ?>&date_to=<?php echo date('Y-m-d'); ?>&format=csv" class="btn btn-success">📥 CSV</a>
            <a href="reports.php" class="btn btn-danger">📋 Все отчёты</a>
        </div>
    </div>
    
    <h3 style="margin-bottom: 15px;">📅 Заказы на сегодня</h3>
    <?php if (empty($todayOrders)): ?>
        <p style="color: #666;">Нет заказов на сегодня</p>
    <?php else: ?>
        <table>
            <tr><th>№</th><th>Время</th><th>Клиент</th><th>Мастер</th><th>Услуга</th><th>Статус</th></tr>
            <?php foreach ($todayOrders as $o): ?>
            <tr>
                <td>#<?php echo $o['id']; ?></td>
                <td><?php echo e(substr($o['order_time'], 0, 5)); ?></td>
                <td><?php echo e($o['client_name']); ?><br><small style="color:#666;"><?php echo e($o['client_phone']); ?></small></td>
                <td><?php echo e($o['master_name']); ?></td>
                <td><?php echo e($o['service_name']); ?></td>
                <td><span class="status status-<?php echo $o['status']; ?>"><?php echo getStatusLabel($o['status']); ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    <?php
}

function renderOrders($db) {
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $orders = $db->getOrders($status ? $status : null);
    $clients = $db->getClients();
    $masters = $db->getMasters();
    $services = $db->getServiceTypes();
    $doors = $db->getDoorTypes();
    ?>
    <div class="page-header">
        <h2>📦 Заказы</h2>
        <button onclick="openModal('orderModal')" class="btn btn-success">+ Новый заказ</button>
    </div>
    
    <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="?page=orders" class="btn <?php echo !$status ? 'btn-primary' : 'btn-secondary'; ?>">Все</a>
        <a href="?page=orders&status=new" class="btn <?php echo $status === 'new' ? 'btn-primary' : 'btn-secondary'; ?>">Новые</a>
        <a href="?page=orders&status=confirmed" class="btn <?php echo $status === 'confirmed' ? 'btn-primary' : 'btn-secondary'; ?>">Подтверждённые</a>
        <a href="?page=orders&status=in_progress" class="btn <?php echo $status === 'in_progress' ? 'btn-primary' : 'btn-secondary'; ?>">В работе</a>
        <a href="?page=orders&status=completed" class="btn <?php echo $status === 'completed' ? 'btn-primary' : 'btn-secondary'; ?>">Завершённые</a>
    </div>
    
    <table>
        <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Мастер</th><th>Услуга</th><th>Адрес</th><th>Статус</th><th>Сумма</th><th></th></tr>
        <?php foreach ($orders as $o): ?>
        <tr>
            <td><strong>#<?php echo $o['id']; ?></strong></td>
            <td><?php echo e($o['order_date']); ?><br><small><?php echo e(substr($o['order_time'], 0, 5)); ?></small></td>
            <td><?php echo e($o['client_name']); ?><br><small style="color:#666;"><?php echo e($o['client_phone']); ?></small></td>
            <td><?php echo e($o['master_name']); ?></td>
            <td><?php echo e($o['service_name']); ?><br><small style="color:#666;"><?php echo e($o['door_name']); ?></small></td>
            <td><small><?php echo e(mb_substr($o['address'], 0, 30)); ?>...</small></td>
            <td>
                <form method="post" action="?page=orders&action=update_status" style="display:inline;">
                    <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                    <select name="status" onchange="this.form.submit()" class="status status-<?php echo $o['status']; ?>" style="border:none;cursor:pointer;">
                        <option value="new" <?php echo $o['status'] === 'new' ? 'selected' : ''; ?>>Новый</option>
                        <option value="confirmed" <?php echo $o['status'] === 'confirmed' ? 'selected' : ''; ?>>Подтверждён</option>
                        <option value="in_progress" <?php echo $o['status'] === 'in_progress' ? 'selected' : ''; ?>>В работе</option>
                        <option value="completed" <?php echo $o['status'] === 'completed' ? 'selected' : ''; ?>>Завершён</option>
                        <option value="cancelled" <?php echo $o['status'] === 'cancelled' ? 'selected' : ''; ?>>Отменён</option>
                    </select>
                </form>
            </td>
            <td><?php echo number_format(isset($o['total_price']) ? $o['total_price'] : 0, 0, '.', ' '); ?> ₽</td>
            <td>
                <button onclick="editItem('orderModal', <?php echo e(json_encode($o)); ?>)" class="btn btn-sm btn-primary">✏️</button>
                <form method="post" action="?page=orders&action=delete_order" style="display:inline;" onsubmit="return confirmDelete()">
                    <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                    <button class="btn btn-sm btn-danger">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <?php renderOrderModal($clients, $masters, $services, $doors); ?>
    <?php
}

function renderClients($db) {
    $clients = $db->getClients();
    ?>
    <div class="page-header">
        <h2>👥 Клиенты</h2>
        <button onclick="openModal('clientModal')" class="btn btn-success">+ Добавить</button>
    </div>
    
    <table>
        <tr><th>ID</th><th>Имя</th><th>Телефон</th><th>Адрес</th><th>Заказов</th><th>Сумма</th><th></th></tr>
        <?php foreach ($clients as $c): ?>
        <tr>
            <td><?php echo $c['id']; ?></td>
            <td><strong><?php echo e($c['name']); ?></strong></td>
            <td><?php echo e($c['phone']); ?></td>
            <td><small><?php echo e(mb_substr($c['address'], 0, 40)); ?></small></td>
            <td><?php echo isset($c['total_orders']) ? $c['total_orders'] : 0; ?></td>
            <td><?php echo number_format(isset($c['total_spent']) ? $c['total_spent'] : 0, 0, '.', ' '); ?> ₽</td>
            <td>
                <button onclick="editItem('clientModal', <?php echo e(json_encode($c)); ?>)" class="btn btn-sm btn-primary">✏️</button>
                <form method="post" action="?page=clients&action=delete_client" style="display:inline;" onsubmit="return confirmDelete()">
                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                    <button class="btn btn-sm btn-danger">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <div id="clientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Клиент</h3><button class="modal-close" onclick="closeModal('clientModal')">&times;</button></div>
            <div class="modal-body">
                <form method="post" action="?page=clients&action=save_client">
                    <input type="hidden" name="id">
                    <div class="form-group"><label>Имя *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Телефон *</label><input type="text" name="phone" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email"></div>
                    <div class="form-group"><label>Адрес</label><textarea name="address"></textarea></div>
                    <div class="form-group"><label>Telegram ID</label><input type="text" name="telegram_id"></div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>
        </div>
    </div>
    <?php
}

function renderMasters($db) {
    $masters = $db->getMasters(false);
    $services = $db->getServiceTypes(false);
    ?>
    <div class="page-header">
        <h2>👷 Мастера</h2>
        <button onclick="openModal('masterModal')" class="btn btn-success">+ Добавить</button>
    </div>
    
    <table>
        <tr><th></th><th>Имя</th><th>Телефон</th><th>Услуги</th><th></th></tr>
        <?php foreach ($masters as $m): 
            $masterServices = $db->getMasterServices($m['id']);
            $serviceNames = array();
            $serviceIds = array();
            foreach ($masterServices as $ms) {
                $serviceNames[] = $ms['name'];
                $serviceIds[] = $ms['id'];
            }
        ?>
        <tr>
            <td><span class="badge <?php echo $m['is_active'] ? 'badge-active' : 'badge-inactive'; ?>"></span></td>
            <td><strong><?php echo e($m['name']); ?></strong></td>
            <td><?php echo e($m['phone']); ?></td>
            <td><small><?php echo e(implode(', ', $serviceNames)); ?></small></td>
            <td>
                <button onclick="editMaster(<?php echo e(json_encode(array_merge($m, array('services' => $serviceIds)))); ?>)" class="btn btn-sm btn-primary">✏️</button>
                <form method="post" action="?page=masters&action=delete_master" style="display:inline;" onsubmit="return confirmDelete()">
                    <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                    <button class="btn btn-sm btn-danger">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <div id="masterModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Мастер</h3><button class="modal-close" onclick="closeModal('masterModal')">&times;</button></div>
            <div class="modal-body">
                <form method="post" action="?page=masters&action=save_master">
                    <input type="hidden" name="id">
                    <div class="form-group"><label>Имя *</label><input type="text" name="name" required></div>
                    <div class="form-row">
                        <div class="form-group"><label>Телефон</label><input type="text" name="phone"></div>
                        <div class="form-group"><label>Telegram ID</label><input type="text" name="telegram_id"></div>
                    </div>
                    <div class="form-group">
                        <label>Услуги</label>
                        <div class="checkbox-group">
                            <?php foreach ($services as $s): ?>
                            <label><input type="checkbox" name="services[]" value="<?php echo $s['id']; ?>"> <?php echo e($s['name']); ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group"><label><input type="checkbox" name="is_active" value="1" checked> Активен</label></div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    function editMaster(data) {
        openModal('masterModal');
        document.querySelector('#masterModal [name="id"]').value = data.id;
        document.querySelector('#masterModal [name="name"]').value = data.name;
        document.querySelector('#masterModal [name="phone"]').value = data.phone || '';
        document.querySelector('#masterModal [name="telegram_id"]').value = data.telegram_id || '';
        document.querySelector('#masterModal [name="is_active"]').checked = data.is_active == 1;
        var checkboxes = document.querySelectorAll('#masterModal [name="services[]"]');
        for (var i = 0; i < checkboxes.length; i++) {
            checkboxes[i].checked = data.services && data.services.indexOf(parseInt(checkboxes[i].value)) !== -1;
        }
    }
    </script>
    <?php
}

function renderServices($db) {
    $services = $db->getServiceTypes(false);
    ?>
    <div class="page-header">
        <h2>🛠 Услуги</h2>
        <button onclick="openModal('serviceModal')" class="btn btn-success">+ Добавить</button>
    </div>
    
    <table>
        <tr><th></th><th>Название</th><th>Описание</th><th></th></tr>
        <?php foreach ($services as $s): ?>
        <tr>
            <td><span class="badge <?php echo $s['is_active'] ? 'badge-active' : 'badge-inactive'; ?>"></span></td>
            <td><strong><?php echo e($s['name']); ?></strong></td>
            <td><small><?php echo e($s['description']); ?></small></td>
            <td>
                <button onclick="editItem('serviceModal', <?php echo e(json_encode($s)); ?>)" class="btn btn-sm btn-primary">✏️</button>
                <form method="post" action="?page=services&action=delete_service" style="display:inline;" onsubmit="return confirmDelete()">
                    <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                    <button class="btn btn-sm btn-danger">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <div id="serviceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Услуга</h3><button class="modal-close" onclick="closeModal('serviceModal')">&times;</button></div>
            <div class="modal-body">
                <form method="post" action="?page=services&action=save_service">
                    <input type="hidden" name="id">
                    <div class="form-group"><label>Название *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Описание</label><textarea name="description"></textarea></div>
                    <div class="form-group"><label><input type="checkbox" name="is_active" value="1" checked> Активна</label></div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>
        </div>
    </div>
    <?php
}

function renderDoors($db) {
    $doors = $db->getDoorTypes(false);
    ?>
    <div class="page-header">
        <h2>🚪 Типы дверей</h2>
        <button onclick="openModal('doorModal')" class="btn btn-success">+ Добавить</button>
    </div>
    
    <table>
        <tr><th></th><th>Название</th><th>Базовая цена</th><th></th></tr>
        <?php foreach ($doors as $d): ?>
        <tr>
            <td><span class="badge <?php echo $d['is_active'] ? 'badge-active' : 'badge-inactive'; ?>"></span></td>
            <td><strong><?php echo e($d['name']); ?></strong></td>
            <td><?php echo number_format($d['base_price'], 0, '.', ' '); ?> ₽</td>
            <td>
                <button onclick="editItem('doorModal', <?php echo e(json_encode($d)); ?>)" class="btn btn-sm btn-primary">✏️</button>
                <form method="post" action="?page=doors&action=delete_door" style="display:inline;" onsubmit="return confirmDelete()">
                    <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                    <button class="btn btn-sm btn-danger">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <div id="doorModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Тип двери</h3><button class="modal-close" onclick="closeModal('doorModal')">&times;</button></div>
            <div class="modal-body">
                <form method="post" action="?page=doors&action=save_door">
                    <input type="hidden" name="id">
                    <div class="form-group"><label>Название *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Базовая цена (₽)</label><input type="number" name="base_price" step="0.01" value="0"></div>
                    <div class="form-group"><label><input type="checkbox" name="is_active" value="1" checked> Активен</label></div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>
        </div>
    </div>
    <?php
}

function renderSettings($db) {
    $settings = $db->getAllSettings();
    ?>
    <div class="page-header">
        <h2>⚙️ Настройки системы</h2>
    </div>
    
    <form method="post" action="?page=settings&action=save_settings">
        <table>
            <tr><th>Параметр</th><th>Значение</th><th>Описание</th></tr>
            <?php foreach ($settings as $s): ?>
            <tr>
                <td><code><?php echo e($s['key']); ?></code></td>
                <td><input type="text" name="settings[<?php echo e($s['key']); ?>]" value="<?php echo e($s['value']); ?>" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;"></td>
                <td><small style="color:#666;"><?php echo e($s['description']); ?></small></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary">💾 Сохранить настройки</button>
        </div>
    </form>
    <?php
}

function renderOrderModal($clients, $masters, $services, $doors) {
    ?>
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Заказ</h3><button class="modal-close" onclick="closeModal('orderModal')">&times;</button></div>
            <div class="modal-body">
                <form method="post" action="?page=orders&action=save_order">
                    <input type="hidden" name="id">
                    <div class="form-group">
                        <label>Клиент *</label>
                        <select name="client_id" required>
                            <option value="">-- Выберите --</option>
                            <?php foreach ($clients as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo e($c['name']); ?> (<?php echo e($c['phone']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Мастер *</label>
                            <select name="master_id" required>
                                <option value="">-- Выберите --</option>
                                <?php foreach ($masters as $m): ?>
                                <option value="<?php echo $m['id']; ?>"><?php echo e($m['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Услуга *</label>
                            <select name="service_type_id" required>
                                <option value="">-- Выберите --</option>
                                <?php foreach ($services as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo e($s['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Тип двери</label>
                        <select name="door_type_id">
                            <option value="">-- Не выбран --</option>
                            <?php foreach ($doors as $d): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo e($d['name']); ?> (<?php echo number_format($d['base_price'], 0); ?> ₽)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Адрес *</label><input type="text" name="address" required></div>
                    <div class="form-row">
                        <div class="form-group"><label>Дата *</label><input type="date" name="order_date" required value="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="form-group"><label>Время *</label><input type="time" name="order_time" required value="10:00"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Статус</label>
                            <select name="status">
                                <option value="new">Новый</option>
                                <option value="confirmed">Подтверждён</option>
                                <option value="in_progress">В работе</option>
                                <option value="completed">Завершён</option>
                                <option value="cancelled">Отменён</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Сумма (₽)</label><input type="number" name="total_price" step="0.01" value="0"></div>
                    </div>
                    <div class="form-group"><label>Примечания</label><textarea name="notes"></textarea></div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>
        </div>
    </div>
    <?php
}

// ==========================================
// НОВАЯ ФУНКЦИЯ - УПРАВЛЕНИЕ БОТОМ
// ==========================================

function renderBotManagement($db) {
    ?>
    <div class="page-header">
        <h2>🤖 Управление Telegram ботом</h2>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
        <!-- Статус бота -->
        <div style="background: white; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px;">
            <h3 style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <span id="statusIndicator" style="width: 12px; height: 12px; border-radius: 50%; background: #999;"></span>
                Статус бота
            </h3>
            <div id="botStatus" style="font-size: 14px; color: #666; margin-bottom: 20px;">
                Загрузка...
            </div>
            
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button onclick="startBot()" class="btn btn-success" id="startBtn">
                    ▶️ Запустить
                </button>
                <button onclick="stopBot()" class="btn btn-danger" id="stopBtn">
                    ⏹️ Остановить
                </button>
                <button onclick="restartBot()" class="btn btn-primary" id="restartBtn">
                    🔄 Перезапустить
                </button>
            </div>
        </div>
        
        <!-- Настройки бота -->
        <div style="background: white; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px;">
            <h3 style="margin-bottom: 15px;">⚙️ Настройки</h3>
            <form method="post" action="?page=bot&action=save_bot_settings">
                <div class="form-group">
                    <label>Токен бота</label>
                    <input type="text" name="telegram_bot_token" 
                           value="<?php echo e($db->getSetting('telegram_bot_token')); ?>" 
                           placeholder="123456:ABC-DEF...">
                </div>
                <div class="form-group">
                    <label>ID админов (через запятую)</label>
                    <input type="text" name="telegram_admin_ids" 
                           value="<?php echo e($db->getSetting('telegram_admin_ids')); ?>" 
                           placeholder="123456789,987654321">
                </div>
                <button type="submit" class="btn btn-primary">💾 Сохранить</button>
            </form>
        </div>
    </div>
    
    <!-- Логи бота -->
    <div style="background: white; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3>📋 Логи бота</h3>
            <div style="display: flex; gap: 10px;">
                <button onclick="refreshLogs()" class="btn btn-sm btn-primary">🔄 Обновить</button>
                <button onclick="clearLogs()" class="btn btn-sm btn-danger">🗑️ Очистить</button>
            </div>
        </div>
        <div id="botLogs" style="background: #1e1e1e; color: #d4d4d4; padding: 15px; border-radius: 8px; font-family: 'Courier New', monospace; font-size: 12px; max-height: 400px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">
            Загрузка логов...
        </div>
    </div>
    
    <script>
    // Проверка доступности bot_control.php
    fetch('bot_control.php', { method: 'HEAD' })
        .then(response => {
            if (!response.ok) {
                console.error('bot_control.php недоступен:', response.status);
                alert('Ошибка: файл bot_control.php не найден или недоступен');
            }
        })
        .catch(err => {
            console.error('Не удалось подключиться к bot_control.php:', err);
            alert('Ошибка подключения к bot_control.php. Проверьте, что файл создан.');
        });

    // Обновление статуса бота
    function updateBotStatus() {
        fetch('bot_control.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=status'
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            const statusDiv = document.getElementById('botStatus');
            const indicator = document.getElementById('statusIndicator');
            const startBtn = document.getElementById('startBtn');
            const stopBtn = document.getElementById('stopBtn');
            const restartBtn = document.getElementById('restartBtn');
            
            if (data.running) {
                statusDiv.innerHTML = '<strong style="color: #27ae60;">✅ Бот работает</strong><br><small>PID: ' + data.pid + '</small>';
                indicator.style.background = '#27ae60';
                startBtn.disabled = true;
                stopBtn.disabled = false;
                restartBtn.disabled = false;
            } else {
                statusDiv.innerHTML = '<strong style="color: #e74c3c;">⏹️ Бот остановлен</strong>';
                indicator.style.background = '#e74c3c';
                startBtn.disabled = false;
                stopBtn.disabled = true;
                restartBtn.disabled = true;
            }
        })
        .catch(err => {
            console.error('Ошибка получения статуса:', err);
            document.getElementById('botStatus').innerHTML = '<span style="color: #e74c3c;">Ошибка: ' + err.message + '</span>';
        });
    }

    // Запуск бота
    function startBot() {
        if (!confirm('Запустить Telegram бота?')) return;
        
        const startBtn = document.getElementById('startBtn');
        startBtn.disabled = true;
        startBtn.innerHTML = '⏳ Запуск...';
        
        fetch('bot_control.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=start'
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            alert(data.message);
            updateBotStatus();
            refreshLogs();
            startBtn.innerHTML = '▶️ Запустить';
        })
        .catch(err => {
            alert('Ошибка запуска: ' + err.message);
            startBtn.disabled = false;
            startBtn.innerHTML = '▶️ Запустить';
        });
    }

    // Остановка бота
    function stopBot() {
        if (!confirm('Остановить бота?')) return;
        
        const stopBtn = document.getElementById('stopBtn');
        stopBtn.disabled = true;
        stopBtn.innerHTML = '⏳ Остановка...';
        
        fetch('bot_control.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=stop'
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            alert(data.message);
            updateBotStatus();
            stopBtn.innerHTML = '⏹️ Остановить';
        })
        .catch(err => {
            alert('Ошибка остановки: ' + err.message);
            stopBtn.disabled = false;
            stopBtn.innerHTML = '⏹️ Остановить';
        });
    }

    // Перезапуск бота
    function restartBot() {
        if (!confirm('Перезапустить бота?')) return;
        
        const restartBtn = document.getElementById('restartBtn');
        restartBtn.disabled = true;
        restartBtn.innerHTML = '⏳ Перезапуск...';
        
        fetch('bot_control.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=restart'
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            alert(data.message);
            updateBotStatus();
            refreshLogs();
            restartBtn.innerHTML = '🔄 Перезапустить';
        })
        .catch(err => {
            alert('Ошибка перезапуска: ' + err.message);
            restartBtn.disabled = false;
            restartBtn.innerHTML = '🔄 Перезапустить';
        });
    }

    // Обновление логов
    function refreshLogs() {
        fetch('bot_control.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=logs&lines=100'
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            const logsDiv = document.getElementById('botLogs');
            logsDiv.textContent = data.logs || 'Логи пусты';
            logsDiv.scrollTop = logsDiv.scrollHeight;
        })
        .catch(err => {
            console.error('Ошибка загрузки логов:', err);
            document.getElementById('botLogs').textContent = 'Ошибка загрузки логов: ' + err.message;
        });
    }

    // Очистка логов
    function clearLogs() {
        if (!confirm('Очистить все логи?')) return;
        
        fetch('bot_control.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=clear_logs'
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            alert(data.message);
            refreshLogs();
        })
        .catch(err => {
            alert('Ошибка очистки логов: ' + err.message);
        });
    }

    // Автообновление статуса каждые 5 секунд
    setInterval(updateBotStatus, 5000);

    // Автообновление логов каждые 10 секунд
    setInterval(refreshLogs, 10000);

    // Первоначальная загрузка
    updateBotStatus();
    refreshLogs();
    </script>
    <?php
}
