<?php
/**
 * Скрипт для генерации отчета по оценкам задач
 */

require_once __DIR__ . '/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/../config/settings.php';

// Параметры командной строки
$options = getopt('', ['user:', 'date-from:', 'date-to:', 'format:', 'output:']);

$userId = $options['user'] ?? null;
$dateFrom = $options['date-from'] ?? date('Y-m-d', strtotime('-1 month'));
$dateTo = $options['date-to'] ?? date('Y-m-d');
$format = $options['format'] ?? 'text';
$output = $options['output'] ?? 'stdout';

try {
    // Создаем экземпляр системы
    $ratingSystem = new TaskRatingSystem($config);
    
    // Получаем статистику
    $stats = $ratingSystem->getRatingStats($userId, $dateFrom, $dateTo);
    
    // Получаем детальную информацию о задачах
    $filter = [
        '!=' . $config['custom_fields']['rating'] => '',
        '>=' . $config['custom_fields']['rating_date'] => $dateFrom,
        '<=' . $config['custom_fields']['rating_date'] => $dateTo
    ];
    
    if ($userId) {
        $filter['RESPONSIBLE_ID'] = $userId;
    }
    
    $tasks = $ratingSystem->api->getTasks($filter);
    
    // Формируем отчет
    $report = generateReport($stats, $tasks['result'], $config, $dateFrom, $dateTo, $userId);
    
    // Выводим отчет
    if ($output === 'stdout') {
        if ($format === 'json') {
            echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } else {
            echo $report;
        }
    } else {
        file_put_contents($output, $format === 'json' ? json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $report);
        echo "Отчет сохранен в файл: $output\n";
    }
    
} catch (Exception $e) {
    echo "Ошибка генерации отчета: " . $e->getMessage() . "\n";
    exit(1);
}

/**
 * Генерирует отчет
 */
function generateReport($stats, $tasks, $config, $dateFrom, $dateTo, $userId) {
    $report = '';
    
    // Заголовок отчета
    $report .= "ОТЧЕТ ПО ОЦЕНКАМ ЗАДАЧ\n";
    $report .= "Период: $dateFrom - $dateTo\n";
    if ($userId) {
        $report .= "Пользователь: ID $userId\n";
    }
    $report .= "Дата формирования: " . date('Y-m-d H:i:s') . "\n";
    $report .= str_repeat("=", 50) . "\n\n";
    
    // Общая статистика
    $report .= "ОБЩАЯ СТАТИСТИКА:\n";
    $report .= "Всего оценок: {$stats['total']}\n";
    $report .= "Средняя оценка: {$stats['average']}\n\n";
    
    // Распределение оценок
    $report .= "РАСПРЕДЕЛЕНИЕ ОЦЕНОК:\n";
    foreach ($stats['ratings'] as $rating => $count) {
        if ($count > 0) {
            $percentage = round(($count / $stats['total']) * 100, 1);
            $ratingName = $config['rating']['scale'][$rating]['name'];
            $report .= sprintf("  %d - %s: %d (%s%%)\n", $rating, $ratingName, $count, $percentage);
        }
    }
    $report .= "\n";
    
    // Детальная информация по задачам
    if (!empty($tasks)) {
        $report .= "ДЕТАЛЬНАЯ ИНФОРМАЦИЯ ПО ЗАДАЧАМ:\n";
        $report .= str_repeat("-", 80) . "\n";
        
        foreach ($tasks as $task) {
            $rating = $task[$config['custom_fields']['rating']];
            $comment = $task[$config['custom_fields']['rating_comment']] ?? '';
            $date = $task[$config['custom_fields']['rating_date']] ?? '';
            $ratingUser = $task[$config['custom_fields']['rating_user']] ?? '';
            
            $ratingName = $config['rating']['scale'][$rating]['name'];
            
            $report .= sprintf("Задача #%d: %s\n", $task['id'], $task['title']);
            $report .= sprintf("  Оценка: %d - %s\n", $rating, $ratingName);
            if (!empty($comment)) {
                $report .= sprintf("  Комментарий: %s\n", $comment);
            }
            $report .= sprintf("  Дата оценки: %s\n", $date);
            if (!empty($ratingUser) && $ratingUser !== 'system') {
                $report .= sprintf("  Оценил: ID %s\n", $ratingUser);
            } elseif ($ratingUser === 'system') {
                $report .= "  Оценил: Система (автоматически)\n";
            }
            $report .= "\n";
        }
    }
    
    // Анализ качества
    $report .= "АНАЛИЗ КАЧЕСТВА:\n";
    $excellentCount = $stats['ratings'][4] ?? 0;
    $goodCount = $stats['ratings'][3] ?? 0;
    $satisfactoryCount = $stats['ratings'][2] ?? 0;
    $poorCount = ($stats['ratings'][1] ?? 0) + ($stats['ratings'][0] ?? 0);
    
    $excellentPercent = $stats['total'] > 0 ? round(($excellentCount / $stats['total']) * 100, 1) : 0;
    $goodPercent = $stats['total'] > 0 ? round(($goodCount / $stats['total']) * 100, 1) : 0;
    $satisfactoryPercent = $stats['total'] > 0 ? round(($satisfactoryCount / $stats['total']) * 100, 1) : 0;
    $poorPercent = $stats['total'] > 0 ? round(($poorCount / $stats['total']) * 100, 1) : 0;
    
    $report .= "Отличное качество (4): $excellentCount ($excellentPercent%)\n";
    $report .= "Хорошее качество (3): $goodCount ($goodPercent%)\n";
    $report .= "Удовлетворительное качество (2): $satisfactoryCount ($satisfactoryPercent%)\n";
    $report .= "Низкое качество (0-1): $poorCount ($poorPercent%)\n\n";
    
    // Рекомендации
    $report .= "РЕКОМЕНДАЦИИ:\n";
    if ($poorPercent > 20) {
        $report .= "- Высокий процент низких оценок. Рекомендуется провести анализ причин.\n";
    }
    if ($excellentPercent < 30) {
        $report .= "- Низкий процент отличных оценок. Рассмотрите возможность улучшения процессов.\n";
    }
    if ($stats['average'] < 3) {
        $report .= "- Средняя оценка ниже 3. Требуется внимание к качеству выполнения задач.\n";
    }
    if ($stats['average'] >= 3.5) {
        $report .= "- Отличные показатели качества! Продолжайте в том же духе.\n";
    }
    
    return $report;
}

// Справка по использованию
if (isset($options['help']) || empty($options)) {
    echo "Использование: php rating_report.php [опции]\n\n";
    echo "Опции:\n";
    echo "  --user=ID          ID пользователя для фильтрации\n";
    echo "  --date-from=DATE   Дата начала периода (YYYY-MM-DD)\n";
    echo "  --date-to=DATE     Дата окончания периода (YYYY-MM-DD)\n";
    echo "  --format=FORMAT    Формат отчета (text|json)\n";
    echo "  --output=FILE      Файл для сохранения отчета\n";
    echo "  --help             Показать эту справку\n\n";
    echo "Примеры:\n";
    echo "  php rating_report.php --date-from=2024-01-01 --date-to=2024-01-31\n";
    echo "  php rating_report.php --user=1 --format=json --output=report.json\n";
    exit(0);
}