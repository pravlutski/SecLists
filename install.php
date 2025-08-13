<?php
/**
 * Скрипт установки системы оценки задач Битрикс24
 */

require_once __DIR__ . '/php/TaskRatingSystem.php';

// Загружаем конфигурацию
$config = require __DIR__ . '/config/settings.php';

echo "=== Установка системы оценки задач Битрикс24 ===\n\n";

try {
    // Создаем экземпляр системы
    $ratingSystem = new TaskRatingSystem($config);
    
    echo "1. Проверка подключения к Битрикс24...\n";
    
    // Проверяем подключение
    try {
        $users = $ratingSystem->api->getUsers(['ACTIVE' => true]);
        echo "✓ Подключение успешно. Найдено пользователей: " . count($users['result']) . "\n";
    } catch (Exception $e) {
        echo "✗ Ошибка подключения: " . $e->getMessage() . "\n";
        echo "Проверьте настройки в config/settings.php\n";
        exit(1);
    }
    
    echo "\n2. Создание кастомных полей...\n";
    
    // Создаем кастомные поля для задач
    $customFields = [
        'rating' => [
            'FIELD_NAME' => $config['custom_fields']['rating'],
            'USER_TYPE_ID' => 'integer',
            'XML_ID' => 'TASK_RATING',
            'SORT' => 100,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'SETTINGS' => [
                'MIN_VALUE' => 0,
                'MAX_VALUE' => 4,
                'DEFAULT_VALUE' => ''
            ]
        ],
        'rating_comment' => [
            'FIELD_NAME' => $config['custom_fields']['rating_comment'],
            'USER_TYPE_ID' => 'string',
            'XML_ID' => 'TASK_RATING_COMMENT',
            'SORT' => 101,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'SETTINGS' => [
                'SIZE' => 20,
                'ROWS' => 3,
                'REGEXP' => '',
                'MIN_LENGTH' => 0,
                'MAX_LENGTH' => 0,
                'DEFAULT_VALUE' => ''
            ]
        ],
        'rating_date' => [
            'FIELD_NAME' => $config['custom_fields']['rating_date'],
            'USER_TYPE_ID' => 'datetime',
            'XML_ID' => 'TASK_RATING_DATE',
            'SORT' => 102,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'N',
            'SETTINGS' => [
                'DEFAULT_VALUE' => [
                    'TYPE' => 'NONE',
                    'VALUE' => ''
                ]
            ]
        ],
        'rating_user' => [
            'FIELD_NAME' => $config['custom_fields']['rating_user'],
            'USER_TYPE_ID' => 'integer',
            'XML_ID' => 'TASK_RATING_USER',
            'SORT' => 103,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'Y',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'N'
        ],
        'notification_sent' => [
            'FIELD_NAME' => $config['custom_fields']['notification_sent'],
            'USER_TYPE_ID' => 'datetime',
            'XML_ID' => 'TASK_NOTIFICATION_SENT',
            'SORT' => 104,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'N',
            'EDIT_IN_LIST' => 'N',
            'SETTINGS' => [
                'DEFAULT_VALUE' => [
                    'TYPE' => 'NONE',
                    'VALUE' => ''
                ]
            ]
        ]
    ];
    
    foreach ($customFields as $fieldName => $fieldConfig) {
        try {
            $result = $ratingSystem->api->createCustomField('TASK', $fieldConfig);
            echo "✓ Создано поле: $fieldName\n";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'already exists') !== false) {
                echo "✓ Поле уже существует: $fieldName\n";
            } else {
                echo "✗ Ошибка создания поля $fieldName: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n3. Создание директории для логов...\n";
    
    // Создаем директорию для логов
    $logDir = dirname($config['logging']['file']);
    if (!is_dir($logDir)) {
        if (mkdir($logDir, 0755, true)) {
            echo "✓ Директория логов создана: $logDir\n";
        } else {
            echo "✗ Ошибка создания директории логов: $logDir\n";
        }
    } else {
        echo "✓ Директория логов уже существует: $logDir\n";
    }
    
    echo "\n4. Проверка веб-хука...\n";
    
    // Проверяем доступность веб-хука
    $webhookUrl = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST'] . 
                  dirname($_SERVER['REQUEST_URI']) . '/webhook/task_status_change.php';
    
    echo "URL веб-хука: $webhookUrl\n";
    echo "Убедитесь, что этот URL доступен извне и добавьте его в настройки Битрикс24\n";
    
    echo "\n5. Настройка cron для автоматической оценки...\n";
    
    $cronScript = __DIR__ . '/php/auto_rating_cron.php';
    echo "Добавьте в crontab:\n";
    echo "0 9 * * * php $cronScript\n";
    echo "Это будет запускать автоматическую оценку каждый день в 9:00\n";
    
    echo "\n=== Установка завершена ===\n\n";
    
    echo "Следующие шаги:\n";
    echo "1. Настройте веб-хук в Битрикс24:\n";
    echo "   - Перейдите в Настройки > Интеграция > Веб-хуки\n";
    echo "   - Добавьте новый веб-хук с URL: $webhookUrl\n";
    echo "   - Выберите события: ONTASKUPDATE\n\n";
    
    echo "2. Добавьте JavaScript код в портал:\n";
    echo "   - Скопируйте содержимое файла js/task-rating-tab.js\n";
    echo "   - Добавьте его в настройки портала (Настройки > Настройки продукта > Дополнительные настройки > Пользовательские скрипты)\n\n";
    
    echo "3. Добавьте CSS стили:\n";
    echo "   - Скопируйте содержимое файла js/task-rating-styles.css\n";
    echo "   - Добавьте его в настройки портала (Настройки > Настройки продукта > Дополнительные настройки > Пользовательские стили)\n\n";
    
    echo "4. Настройте cron для автоматической оценки:\n";
    echo "   - Выполните команду: crontab -e\n";
    echo "   - Добавьте строку: 0 9 * * * php $cronScript\n\n";
    
    echo "5. Проверьте работу системы:\n";
    echo "   - Создайте тестовую задачу\n";
    echo "   - Переведите её в статус 'Завершена'\n";
    echo "   - Проверьте появление уведомления\n";
    echo "   - Проверьте работу формы оценки\n\n";
    
} catch (Exception $e) {
    echo "✗ Критическая ошибка: " . $e->getMessage() . "\n";
    exit(1);
}