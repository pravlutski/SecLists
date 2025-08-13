<?php
/**
 * Основной класс системы оценки задач
 */

require_once __DIR__ . '/Bitrix24API.php';

class TaskRatingSystem
{
    private $api;
    private $config;
    
    public function __construct($config)
    {
        $this->config = $config;
        $this->api = new Bitrix24API($config);
    }
    
    /**
     * Обрабатывает изменение статуса задачи
     */
    public function handleTaskStatusChange($taskId, $newStatus, $oldStatus = null)
    {
        try {
            $this->api->log("Обработка изменения статуса задачи $taskId: $oldStatus -> $newStatus");
            
            // Проверяем, что задача перешла в статус "Завершена"
            if ($newStatus == $this->config['task_statuses']['completed']) {
                $this->processCompletedTask($taskId);
            }
            
            // Проверяем, что задача перешла в статус "Завершена (контроль)"
            if ($newStatus == $this->config['task_statuses']['completed_control']) {
                $this->processCompletedControlTask($taskId);
            }
            
        } catch (Exception $e) {
            $this->api->log("Ошибка при обработке изменения статуса: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Обрабатывает завершенную задачу без контроля
     */
    private function processCompletedTask($taskId)
    {
        $task = $this->api->getTask($taskId);
        $taskData = $task['result'];
        
        // Проверяем, не была ли уже отправлена оценка
        if ($this->isTaskRated($taskData)) {
            return;
        }
        
        // Отправляем уведомление постановщику
        $this->sendRatingNotification($taskData);
        
        // Отмечаем, что уведомление отправлено
        $this->markNotificationSent($taskId);
    }
    
    /**
     * Обрабатывает завершенную задачу с контролем
     */
    private function processCompletedControlTask($taskId)
    {
        $task = $this->api->getTask($taskId);
        $taskData = $task['result'];
        
        // Для задач с контролем оценка будет запрошена при нажатии "Принять"
        $this->api->log("Задача $taskId требует контроля постановщика");
    }
    
    /**
     * Отправляет уведомление о необходимости оценки
     */
    private function sendRatingNotification($taskData)
    {
        $responsibleId = $taskData['responsibleId'];
        $taskName = $taskData['title'];
        $taskId = $taskData['id'];
        
        $message = str_replace(
            '{task_name}',
            $taskName,
            $this->config['notifications']['message']
        );
        
        $link = "https://{$this->config['bitrix24']['domain']}/company/personal/user/0/tasks/task/view/{$taskId}/";
        
        $this->api->sendNotification(
            $responsibleId,
            $message,
            $this->config['notifications']['title'],
            $link
        );
        
        $this->api->log("Отправлено уведомление пользователю $responsibleId о задаче $taskId");
    }
    
    /**
     * Отмечает, что уведомление было отправлено
     */
    private function markNotificationSent($taskId)
    {
        $fieldName = $this->config['custom_fields']['notification_sent'];
        
        $this->api->updateTask($taskId, [
            $fieldName => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Проверяет, была ли задача уже оценена
     */
    private function isTaskRated($taskData)
    {
        $ratingField = $this->config['custom_fields']['rating'];
        return !empty($taskData[$ratingField]);
    }
    
    /**
     * Устанавливает оценку задачи
     */
    public function setTaskRating($taskId, $rating, $comment = '', $userId = null)
    {
        try {
            // Проверяем валидность оценки
            if (!isset($this->config['rating']['scale'][$rating])) {
                throw new Exception("Неверная оценка: $rating");
            }
            
            // Проверяем необходимость комментария
            if ($this->config['rating']['scale'][$rating]['comment_required'] && empty($comment)) {
                throw new Exception("Для оценки $rating обязателен комментарий");
            }
            
            $fields = [
                $this->config['custom_fields']['rating'] => $rating,
                $this->config['custom_fields']['rating_date'] => date('Y-m-d H:i:s'),
                $this->config['custom_fields']['rating_user'] => $userId ?: 'system'
            ];
            
            if (!empty($comment)) {
                $fields[$this->config['custom_fields']['rating_comment']] = $comment;
            }
            
            $this->api->updateTask($taskId, $fields);
            
            // Удаляем уведомление после оценки
            $this->removeRatingNotification($taskId);
            
            $this->api->log("Установлена оценка $rating для задачи $taskId");
            
            return true;
            
        } catch (Exception $e) {
            $this->api->log("Ошибка при установке оценки: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Удаляет уведомление об оценке
     */
    private function removeRatingNotification($taskId)
    {
        // Здесь можно добавить логику удаления уведомления
        // В Битрикс24 нет прямого API для удаления уведомлений,
        // но можно отметить их как прочитанные
        $this->api->log("Уведомление об оценке задачи $taskId должно быть скрыто");
    }
    
    /**
     * Обрабатывает автоматическую оценку через 7 дней
     */
    public function processAutoRating()
    {
        try {
            $daysAgo = date('Y-m-d H:i:s', strtotime("-{$this->config['rating']['auto_rating_days']} days"));
            
            // Получаем задачи, завершенные более 7 дней назад без оценки
            $filter = [
                'STATUS' => $this->config['task_statuses']['completed'],
                '>=DATE_COMPLETED' => $daysAgo,
                '!=' . $this->config['custom_fields']['rating'] => ''
            ];
            
            $tasks = $this->api->getTasks($filter);
            
            foreach ($tasks['result'] as $task) {
                if (!$this->isTaskRated($task)) {
                    $this->setTaskRating(
                        $task['id'],
                        $this->config['rating']['auto_rating_value'],
                        'Автоматическая оценка через ' . $this->config['rating']['auto_rating_days'] . ' дней',
                        'system'
                    );
                }
            }
            
            $this->api->log("Обработана автоматическая оценка для " . count($tasks['result']) . " задач");
            
        } catch (Exception $e) {
            $this->api->log("Ошибка при автоматической оценке: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Получает статистику оценок
     */
    public function getRatingStats($userId = null, $dateFrom = null, $dateTo = null)
    {
        $filter = [
            '!=' . $this->config['custom_fields']['rating'] => ''
        ];
        
        if ($userId) {
            $filter['RESPONSIBLE_ID'] = $userId;
        }
        
        if ($dateFrom) {
            $filter['>=' . $this->config['custom_fields']['rating_date']] = $dateFrom;
        }
        
        if ($dateTo) {
            $filter['<=' . $this->config['custom_fields']['rating_date']] = $dateTo;
        }
        
        $tasks = $this->api->getTasks($filter);
        
        $stats = [
            'total' => 0,
            'ratings' => [0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0],
            'average' => 0
        ];
        
        $totalRating = 0;
        
        foreach ($tasks['result'] as $task) {
            $rating = $task[$this->config['custom_fields']['rating']];
            if (isset($stats['ratings'][$rating])) {
                $stats['ratings'][$rating]++;
                $totalRating += $rating;
                $stats['total']++;
            }
        }
        
        if ($stats['total'] > 0) {
            $stats['average'] = round($totalRating / $stats['total'], 2);
        }
        
        return $stats;
    }
}