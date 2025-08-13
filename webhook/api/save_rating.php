<?php
/**
 * API endpoint для сохранения оценки задачи
 */

require_once __DIR__ . '/../../php/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/../../config/settings.php';

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

// Получаем данные из запроса
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Проверяем валидность данных
if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Проверяем обязательные поля
$requiredFields = ['taskId', 'rating'];
foreach ($requiredFields as $field) {
    if (!isset($data[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

try {
    // Создаем экземпляр системы оценки
    $ratingSystem = new TaskRatingSystem($config);
    
    // Получаем данные
    $taskId = (int)$data['taskId'];
    $rating = (int)$data['rating'];
    $comment = $data['comment'] ?? '';
    $userId = $data['userId'] ?? null;
    
    // Устанавливаем оценку
    $result = $ratingSystem->setTaskRating($taskId, $rating, $comment, $userId);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Оценка успешно сохранена'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Ошибка при сохранении оценки'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}