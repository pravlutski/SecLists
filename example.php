<?php
/**
 * Пример использования системы оценки задач Битрикс24
 */

require_once __DIR__ . '/php/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/config/settings.php';

// Создаем экземпляр системы
$ratingSystem = new TaskRatingSystem($config);

echo "=== Примеры использования системы оценки задач ===\n\n";

try {
    // Пример 1: Получение статистики оценок
    echo "1. Статистика оценок за последний месяц:\n";
    $stats = $ratingSystem->getRatingStats(
        null, // все пользователи
        date('Y-m-d', strtotime('-1 month')), // с даты
        date('Y-m-d') // по сегодня
    );
    
    echo "   Всего оценок: {$stats['total']}\n";
    echo "   Средняя оценка: {$stats['average']}\n";
    echo "   Распределение:\n";
    foreach ($stats['ratings'] as $rating => $count) {
        if ($count > 0) {
            $percentage = round(($count / $stats['total']) * 100, 1);
            echo "     Оценка $rating: $count ($percentage%)\n";
        }
    }
    echo "\n";
    
    // Пример 2: Статистика для конкретного пользователя
    echo "2. Статистика для пользователя ID 1:\n";
    $userStats = $ratingSystem->getRatingStats(1);
    echo "   Всего оценок: {$userStats['total']}\n";
    echo "   Средняя оценка: {$userStats['average']}\n";
    echo "\n";
    
    // Пример 3: Установка оценки для задачи
    echo "3. Установка оценки для задачи:\n";
    $taskId = 123; // ID тестовой задачи
    $rating = 4; // Оценка
    $comment = "Отличная работа! Все требования выполнены в срок."; // Комментарий
    
    $result = $ratingSystem->setTaskRating($taskId, $rating, $comment, 1);
    
    if ($result) {
        echo "   ✓ Оценка успешно установлена\n";
    } else {
        echo "   ✗ Ошибка при установке оценки\n";
    }
    echo "\n";
    
    // Пример 4: Обработка автоматической оценки
    echo "4. Запуск автоматической оценки:\n";
    $ratingSystem->processAutoRating();
    echo "   ✓ Автоматическая оценка выполнена\n";
    echo "\n";
    
    // Пример 5: Получение информации о задаче
    echo "5. Информация о задаче:\n";
    try {
        $task = $ratingSystem->api->getTask($taskId);
        $taskData = $task['result'];
        
        echo "   Название: {$taskData['title']}\n";
        echo "   Статус: {$taskData['status']}\n";
        echo "   Ответственный: {$taskData['responsibleId']}\n";
        
        // Проверяем оценку
        $ratingField = $config['custom_fields']['rating'];
        if (!empty($taskData[$ratingField])) {
            echo "   Оценка: {$taskData[$ratingField]}\n";
        } else {
            echo "   Оценка: не поставлена\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ Ошибка получения задачи: " . $e->getMessage() . "\n";
    }
    echo "\n";
    
    // Пример 6: Отправка уведомления
    echo "6. Отправка тестового уведомления:\n";
    try {
        $result = $ratingSystem->api->sendNotification(
            1, // ID пользователя
            "Это тестовое уведомление о необходимости оценки задачи.",
            "Тестовое уведомление",
            "https://your-domain.bitrix24.ru/company/personal/user/0/tasks/task/view/123/"
        );
        
        if ($result['result']) {
            echo "   ✓ Уведомление отправлено\n";
        } else {
            echo "   ✗ Ошибка отправки уведомления\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ Ошибка отправки уведомления: " . $e->getMessage() . "\n";
    }
    echo "\n";
    
    // Пример 7: Получение списка пользователей
    echo "7. Список активных пользователей:\n";
    try {
        $users = $ratingSystem->api->getUsers(['ACTIVE' => true]);
        
        foreach (array_slice($users['result'], 0, 5) as $user) { // Показываем только первых 5
            echo "   ID: {$user['ID']}, Имя: {$user['NAME']} {$user['LAST_NAME']}\n";
        }
        
        if (count($users['result']) > 5) {
            echo "   ... и еще " . (count($users['result']) - 5) . " пользователей\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ Ошибка получения пользователей: " . $e->getMessage() . "\n";
    }
    echo "\n";
    
    echo "=== Примеры завершены ===\n";
    
} catch (Exception $e) {
    echo "✗ Критическая ошибка: " . $e->getMessage() . "\n";
    exit(1);
}