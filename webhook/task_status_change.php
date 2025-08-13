<?php
/**
 * Веб-хук для обработки изменений статуса задач
 */

require_once __DIR__ . '/../php/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/../config/settings.php';

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Получаем данные из запроса
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Проверяем валидность данных
if (!$data) {
    http_response_code(400);
    exit('Invalid JSON');
}

// Проверяем секретный ключ (если настроен)
if (!empty($config['security']['webhook_secret'])) {
    $headers = getallheaders();
    $signature = $headers['X-Bitrix24-Signature'] ?? '';
    
    if (empty($signature) || $signature !== $config['security']['webhook_secret']) {
        http_response_code(403);
        exit('Forbidden');
    }
}

// Проверяем IP адрес (если настроен)
if (!empty($config['security']['allowed_ips'])) {
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($clientIp, $config['security']['allowed_ips'])) {
        http_response_code(403);
        exit('IP not allowed');
    }
}

try {
    // Создаем экземпляр системы оценки
    $ratingSystem = new TaskRatingSystem($config);
    
    // Обрабатываем событие
    $event = $data['event'] ?? '';
    $taskId = $data['data']['FIELDS']['ID'] ?? null;
    $newStatus = $data['data']['FIELDS']['STATUS'] ?? null;
    $oldStatus = $data['data']['FIELDS_AFTER']['STATUS'] ?? null;
    
    // Логируем событие
    $ratingSystem->api->log("Получено событие: $event для задачи $taskId");
    
    // Обрабатываем только изменения статуса задач
    if ($event === 'ONTASKUPDATE' && $taskId && $newStatus) {
        $ratingSystem->handleTaskStatusChange($taskId, $newStatus, $oldStatus);
    }
    
    // Отправляем успешный ответ
    http_response_code(200);
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    // Логируем ошибку
    if (isset($ratingSystem)) {
        $ratingSystem->api->log("Ошибка в веб-хуке: " . $e->getMessage(), 'ERROR');
    }
    
    // Отправляем ошибку
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}