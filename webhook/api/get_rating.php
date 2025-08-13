<?php
/**
 * API endpoint для получения оценки задачи
 */

require_once __DIR__ . '/../../php/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/../../config/settings.php';

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

// Получаем ID задачи из параметров
$taskId = $_GET['taskId'] ?? null;

if (!$taskId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing taskId parameter']);
    exit;
}

try {
    // Создаем экземпляр системы оценки
    $ratingSystem = new TaskRatingSystem($config);
    
    // Получаем задачу
    $task = $ratingSystem->api->getTask($taskId);
    $taskData = $task['result'];
    
    // Проверяем, есть ли оценка
    $ratingField = $config['custom_fields']['rating'];
    $commentField = $config['custom_fields']['rating_comment'];
    $dateField = $config['custom_fields']['rating_date'];
    $userField = $config['custom_fields']['rating_user'];
    
    if (empty($taskData[$ratingField])) {
        echo json_encode([
            'success' => true,
            'rating' => null
        ]);
        exit;
    }
    
    // Формируем ответ
    $ratingData = [
        'rating' => (int)$taskData[$ratingField],
        'comment' => $taskData[$commentField] ?? '',
        'date' => $taskData[$dateField] ?? '',
        'user' => $taskData[$userField] ?? ''
    ];
    
    // Получаем информацию о пользователе, если есть
    if (!empty($ratingData['user']) && $ratingData['user'] !== 'system') {
        try {
            $user = $ratingSystem->api->getUser($ratingData['user']);
            if ($user['result']) {
                $ratingData['user'] = $user['result']['NAME'] . ' ' . $user['result']['LAST_NAME'];
            }
        } catch (Exception $e) {
            // Игнорируем ошибки получения пользователя
        }
    }
    
    echo json_encode([
        'success' => true,
        'rating' => $ratingData
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}