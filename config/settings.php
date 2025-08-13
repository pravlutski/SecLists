<?php
/**
 * Конфигурация системы оценки задач Битрикс24
 */

return [
    // Настройки подключения к Битрикс24
    'bitrix24' => [
        'webhook_url' => 'https://your-domain.bitrix24.ru/rest/1/webhook_key/',
        'domain' => 'your-domain.bitrix24.ru',
        'webhook_key' => 'your_webhook_key_here',
    ],
    
    // Настройки оценки
    'rating' => [
        'scale' => [
            0 => [
                'name' => 'Полный провал',
                'comment_required' => true,
                'color' => '#ff0000'
            ],
            1 => [
                'name' => 'Многократный перенос сроков, низкое качество',
                'comment_required' => true,
                'color' => '#ff6600'
            ],
            2 => [
                'name' => 'Частичное соответствие запросу',
                'comment_required' => true,
                'color' => '#ffcc00'
            ],
            3 => [
                'name' => 'Полное соответствие запросу',
                'comment_required' => false,
                'color' => '#00cc00'
            ],
            4 => [
                'name' => 'Превышение ожиданий',
                'comment_required' => false,
                'color' => '#006600'
            ]
        ],
        'auto_rating_days' => 7, // Дни до автоматической оценки
        'auto_rating_value' => 3, // Значение автоматической оценки
    ],
    
    // Статусы задач
    'task_statuses' => [
        'completed' => '5', // ID статуса "Завершена"
        'completed_control' => '6', // ID статуса "Завершена (контроль)"
    ],
    
    // Кастомные поля
    'custom_fields' => [
        'rating' => 'UF_TASK_RATING', // Поле для оценки
        'rating_comment' => 'UF_TASK_RATING_COMMENT', // Поле для комментария
        'rating_date' => 'UF_TASK_RATING_DATE', // Поле для даты оценки
        'rating_user' => 'UF_TASK_RATING_USER', // Поле для пользователя оценки
        'notification_sent' => 'UF_TASK_NOTIFICATION_SENT', // Поле для отметки отправки уведомления
    ],
    
    // Настройки уведомлений
    'notifications' => [
        'title' => 'Оценить результат выполнения задачи',
        'message' => 'Задача "{task_name}" завершена и требует вашей оценки.',
        'link_text' => 'Перейти к задаче',
        'sticky' => true, // Закрепленное уведомление
    ],
    
    // Настройки логирования
    'logging' => [
        'enabled' => true,
        'file' => __DIR__ . '/../logs/rating_system.log',
        'level' => 'INFO', // DEBUG, INFO, WARNING, ERROR
    ],
    
    // Настройки безопасности
    'security' => [
        'webhook_secret' => 'your_webhook_secret_here',
        'allowed_ips' => [], // Разрешенные IP для веб-хуков
    ],
];