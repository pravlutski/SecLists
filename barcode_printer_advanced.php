<?php
// Обработка AJAX запросов для печати
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'print_barcode':
            $barcode = $_POST['barcode'] ?? '';
            $timestamp = date('Y-m-d H:i:s');
            
            // Здесь можно добавить логику сохранения в базу данных
            // saveToDatabase($barcode, $timestamp);
            
            // Возвращаем данные для печати
            echo json_encode([
                'success' => true,
                'message' => 'Штрихкод отправлен на печать',
                'data' => [
                    'barcode' => $barcode,
                    'timestamp' => $timestamp,
                    'operator' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                ]
            ]);
            exit;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Продвинутый сканер штрихкодов</title>
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .main-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2.5em;
            font-weight: 300;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        .content {
            padding: 40px;
        }
        
        .scanner-section {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .barcode-input {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            font-size: 24px;
            border: 3px solid #e9ecef;
            border-radius: 10px;
            text-align: center;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .barcode-input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 20px rgba(0,123,255,0.3);
            background: white;
            transform: scale(1.02);
        }
        
        .status-container {
            margin: 20px 0;
            min-height: 60px;
        }
        
        .status {
            padding: 15px 20px;
            border-radius: 8px;
            font-weight: 500;
            text-align: center;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        
        .status.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        .status.success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status.info {
            background: linear-gradient(135deg, #d1ecf1, #bee5eb);
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .info-panels {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .info-panel {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #007bff;
        }
        
        .info-panel h3 {
            margin: 0 0 15px 0;
            color: #007bff;
        }
        
        .info-panel p {
            margin: 10px 0;
            line-height: 1.6;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        .stat-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .hidden {
            display: none !important;
        }
        
        .print-frame {
            position: absolute;
            left: -9999px;
            top: -9999px;
        }
        
        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .barcode-input {
                font-size: 20px;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="header">
            <h1>📊 Сканер штрихкодов</h1>
            <p>Автоматическая печать без подтверждения</p>
        </div>
        
        <div class="content">
            <div class="scanner-section">
                <input type="text" 
                       id="barcodeInput" 
                       class="barcode-input" 
                       placeholder="🔍 Отсканируйте штрихкод здесь..."
                       autocomplete="off"
                       autofocus
                       spellcheck="false">
                
                <div class="status-container">
                    <div id="status" class="status"></div>
                </div>
            </div>
            
            <div class="stats">
                <div class="stat-item">
                    <div class="stat-number" id="scannedCount">0</div>
                    <div class="stat-label">Отсканировано</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" id="printedCount">0</div>
                    <div class="stat-label">Напечатано</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" id="errorCount">0</div>
                    <div class="stat-label">Ошибок</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" id="lastBarcode">-</div>
                    <div class="stat-label">Последний код</div>
                </div>
            </div>
            
            <div class="info-panels">
                <div class="info-panel">
                    <h3>🖨️ Информация о печати</h3>
                    <p>• Документ печатается автоматически после сканирования</p>
                    <p>• Никаких всплывающих окон или подтверждений</p>
                    <p>• Убедитесь, что принтер подключен и готов</p>
                </div>
                
                <div class="info-panel">
                    <h3>⚙️ Настройки сканера</h3>
                    <p>• Поле автоматически получает фокус</p>
                    <p>• Поддерживает все типы штрихкодов</p>
                    <p>• Работает с Chrome и другими браузерами</p>
                </div>
                
                <div class="info-panel">
                    <h3>📋 Статистика</h3>
                    <p>• Отслеживание количества отсканированных кодов</p>
                    <p>• Подсчет успешных печатей</p>
                    <p>• Мониторинг ошибок</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Скрытый iframe для печати -->
    <iframe id="printFrame" class="print-frame"></iframe>
    
    <script>
        class BarcodeScanner {
            constructor() {
                this.lastBarcode = '';
                this.printTimeout = null;
                this.stats = {
                    scanned: 0,
                    printed: 0,
                    errors: 0
                };
                
                this.elements = {
                    input: document.getElementById('barcodeInput'),
                    status: document.getElementById('status'),
                    printFrame: document.getElementById('printFrame'),
                    scannedCount: document.getElementById('scannedCount'),
                    printedCount: document.getElementById('printedCount'),
                    errorCount: document.getElementById('errorCount'),
                    lastBarcode: document.getElementById('lastBarcode')
                };
                
                this.init();
            }
            
            init() {
                this.bindEvents();
                this.updateStats();
                this.showStatus('Готов к сканированию', 'info');
            }
            
            bindEvents() {
                // Обработчик ввода
                this.elements.input.addEventListener('input', (e) => {
                    this.handleInput(e.target.value.trim());
                });
                
                // Обработчик Enter
                this.elements.input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        this.handleInput(e.target.value.trim());
                    }
                });
                
                // Автофокус
                this.elements.input.addEventListener('blur', () => {
                    setTimeout(() => this.elements.input.focus(), 100);
                });
                
                // Фокус при загрузке
                window.addEventListener('load', () => {
                    this.elements.input.focus();
                });
            }
            
            handleInput(barcode) {
                // Очищаем предыдущий таймаут
                if (this.printTimeout) {
                    clearTimeout(this.printTimeout);
                }
                
                // Если введен штрихкод и он отличается от предыдущего
                if (barcode && barcode !== this.lastBarcode) {
                    this.printTimeout = setTimeout(() => {
                        this.processBarcode(barcode);
                    }, 150); // Задержка для завершения ввода сканера
                }
            }
            
            processBarcode(barcode) {
                this.lastBarcode = barcode;
                this.stats.scanned++;
                this.updateStats();
                
                // Отправляем на печать
                this.printBarcode(barcode);
                
                // Очищаем поле и возвращаем фокус
                setTimeout(() => {
                    this.elements.input.value = '';
                    this.elements.input.focus();
                }, 1000);
            }
            
            printBarcode(barcode) {
                try {
                    const printContent = this.createPrintContent(barcode);
                    
                    // Загружаем в iframe
                    this.elements.printFrame.src = 'data:text/html;charset=utf-8,' + 
                        encodeURIComponent(printContent);
                    
                    // Печатаем после загрузки
                    this.elements.printFrame.onload = () => {
                        setTimeout(() => {
                            try {
                                this.elements.printFrame.contentWindow.print();
                                this.stats.printed++;
                                this.updateStats();
                                this.showStatus(`✅ Штрихкод ${barcode} отправлен на печать`, 'success');
                                
                                // Отправляем данные на сервер
                                this.sendToServer(barcode);
                                
                            } catch (error) {
                                this.handleError('Ошибка при печати', error);
                            }
                        }, 500);
                    };
                    
                } catch (error) {
                    this.handleError('Ошибка при создании документа', error);
                }
            }
            
            createPrintContent(barcode) {
                const now = new Date();
                const dateStr = now.toLocaleDateString('ru-RU');
                const timeStr = now.toLocaleTimeString('ru-RU');
                
                return `
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                        <title>Печать штрихкода ${barcode}</title>
                        <style>
                            @page {
                                margin: 1cm;
                                size: A4;
                            }
                            
                            body {
                                font-family: Arial, sans-serif;
                                margin: 0;
                                padding: 20px;
                                font-size: 12px;
                                line-height: 1.4;
                            }
                            
                            .header {
                                text-align: center;
                                border-bottom: 2px solid #000;
                                padding-bottom: 15px;
                                margin-bottom: 25px;
                            }
                            
                            .header h1 {
                                margin: 0;
                                font-size: 24px;
                                font-weight: bold;
                            }
                            
                            .barcode-section {
                                margin: 30px 0;
                                padding: 20px;
                                border: 2px solid #333;
                                background: #f9f9f9;
                                text-align: center;
                            }
                            
                            .barcode-label {
                                font-size: 14px;
                                font-weight: bold;
                                margin-bottom: 10px;
                                text-transform: uppercase;
                            }
                            
                            .barcode-value {
                                font-size: 28px;
                                font-weight: bold;
                                font-family: 'Courier New', monospace;
                                letter-spacing: 2px;
                                padding: 15px;
                                background: white;
                                border: 1px solid #ccc;
                                margin: 10px 0;
                            }
                            
                            .info-grid {
                                display: grid;
                                grid-template-columns: 1fr 1fr;
                                gap: 20px;
                                margin: 25px 0;
                            }
                            
                            .info-item {
                                padding: 10px;
                                border: 1px solid #ddd;
                                background: #f8f9fa;
                            }
                            
                            .info-label {
                                font-weight: bold;
                                font-size: 11px;
                                color: #666;
                                text-transform: uppercase;
                            }
                            
                            .info-value {
                                font-size: 14px;
                                margin-top: 5px;
                            }
                            
                            .footer {
                                margin-top: 40px;
                                padding-top: 15px;
                                border-top: 1px solid #ccc;
                                font-size: 10px;
                                color: #666;
                                text-align: center;
                            }
                            
                            @media print {
                                .no-print { display: none; }
                                body { margin: 0; }
                            }
                        </style>
                    </head>
                    <body>
                        <div class="header">
                            <h1>ДОКУМЕНТ ПО ШТРИХКОДУ</h1>
                        </div>
                        
                        <div class="barcode-section">
                            <div class="barcode-label">Отсканированный штрихкод</div>
                            <div class="barcode-value">${barcode}</div>
                        </div>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">Дата</div>
                                <div class="info-value">${dateStr}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Время</div>
                                <div class="info-value">${timeStr}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Оператор</div>
                                <div class="info-value">${navigator.userAgent.split(' ')[0]}</div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Статус</div>
                                <div class="info-value">Обработано</div>
                            </div>
                        </div>
                        
                        <div class="footer">
                            <p>Документ сгенерирован автоматически системой сканирования штрихкодов</p>
                            <p>Время печати: ${timeStr} | Дата: ${dateStr}</p>
                        </div>
                        
                        <div class="no-print">
                            <button onclick="window.print()">🖨️ Печать</button>
                            <button onclick="window.close()">❌ Закрыть</button>
                        </div>
                    </body>
                    </html>
                `;
            }
            
            async sendToServer(barcode) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'print_barcode');
                    formData.append('barcode', barcode);
                    
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    if (!result.success) {
                        console.warn('Ошибка отправки на сервер:', result.message);
                    }
                } catch (error) {
                    console.warn('Не удалось отправить данные на сервер:', error);
                }
            }
            
            handleError(message, error) {
                this.stats.errors++;
                this.updateStats();
                this.showStatus(`❌ ${message}`, 'error');
                console.error('Ошибка:', error);
            }
            
            showStatus(message, type = 'info') {
                this.elements.status.textContent = message;
                this.elements.status.className = `status ${type}`;
                this.elements.status.classList.add('show');
                
                setTimeout(() => {
                    this.elements.status.classList.remove('show');
                }, 3000);
            }
            
            updateStats() {
                this.elements.scannedCount.textContent = this.stats.scanned;
                this.elements.printedCount.textContent = this.stats.printed;
                this.elements.errorCount.textContent = this.stats.errors;
                this.elements.lastBarcode.textContent = this.lastBarcode || '-';
            }
        }
        
        // Инициализация сканера при загрузке страницы
        document.addEventListener('DOMContentLoaded', () => {
            new BarcodeScanner();
        });
        
        // Обработка глобальных ошибок
        window.addEventListener('error', (e) => {
            console.error('Глобальная ошибка:', e.error);
        });
    </script>
</body>
</html>