<?php
/**
 * Скрипт для автоматической оценки задач через 7 дней
 * Запускается через cron: 0 9 * * * php /path/to/auto_rating_cron.php
 */

require_once __DIR__ . '/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/../config/settings.php';

try {
    // Создаем экземпляр системы оценки
    $ratingSystem = new TaskRatingSystem($config);
    
    // Обрабатываем автоматическую оценку
    $ratingSystem->processAutoRating();
    
    echo "Автоматическая оценка выполнена успешно\n";
    
} catch (Exception $e) {
    echo "Ошибка при автоматической оценке: " . $e->getMessage() . "\n";
    exit(1);
}