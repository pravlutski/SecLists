<?php
/**
 * Класс для работы с API Битрикс24
 */

class Bitrix24API
{
    private $webhookUrl;
    private $config;
    
    public function __construct($config)
    {
        $this->config = $config;
        $this->webhookUrl = $config['bitrix24']['webhook_url'];
    }
    
    /**
     * Выполняет запрос к API Битрикс24
     */
    public function call($method, $params = [])
    {
        $url = $this->webhookUrl . $method;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP Error: $httpCode");
        }
        
        $response = json_decode($result, true);
        
        if (isset($response['error'])) {
            throw new Exception("API Error: " . $response['error_description']);
        }
        
        return $response;
    }
    
    /**
     * Получает информацию о задаче
     */
    public function getTask($taskId)
    {
        return $this->call('tasks.task.get', [
            'taskId' => $taskId
        ]);
    }
    
    /**
     * Обновляет задачу
     */
    public function updateTask($taskId, $fields)
    {
        return $this->call('tasks.task.update', [
            'taskId' => $taskId,
            'fields' => $fields
        ]);
    }
    
    /**
     * Получает список задач
     */
    public function getTasks($filter = [])
    {
        return $this->call('tasks.task.list', [
            'filter' => $filter
        ]);
    }
    
    /**
     * Отправляет уведомление пользователю
     */
    public function sendNotification($userId, $message, $title = '', $link = '')
    {
        $params = [
            'USER_ID' => $userId,
            'MESSAGE' => $message
        ];
        
        if ($title) {
            $params['TITLE'] = $title;
        }
        
        if ($link) {
            $params['LINK'] = $link;
        }
        
        return $this->call('im.notify.system.add', $params);
    }
    
    /**
     * Получает информацию о пользователе
     */
    public function getUser($userId)
    {
        return $this->call('user.get', [
            'ID' => $userId
        ]);
    }
    
    /**
     * Получает список пользователей
     */
    public function getUsers($filter = [])
    {
        return $this->call('user.get', $filter);
    }
    
    /**
     * Создает кастомное поле
     */
    public function createCustomField($entityId, $field)
    {
        return $this->call('tasks.task.ufield.add', [
            'ENTITY_ID' => $entityId,
            'FIELD' => $field
        ]);
    }
    
    /**
     * Получает список кастомных полей
     */
    public function getCustomFields($entityId)
    {
        return $this->call('tasks.task.ufield.list', [
            'ENTITY_ID' => $entityId
        ]);
    }
    
    /**
     * Логирует сообщение
     */
    public function log($message, $level = 'INFO')
    {
        if (!$this->config['logging']['enabled']) {
            return;
        }
        
        $logFile = $this->config['logging']['file'];
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] [$level] $message" . PHP_EOL;
        
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
}