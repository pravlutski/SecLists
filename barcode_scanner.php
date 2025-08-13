<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сканер штрихкодов с автоматической печатью</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .barcode-input {
            width: 100%;
            padding: 15px;
            font-size: 18px;
            border: 2px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .barcode-input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0,123,255,0.3);
        }
        .status {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            font-weight: bold;
        }
        .status.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .print-info {
            background-color: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #007bff;
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Сканер штрихкодов</h1>
        <p>Отсканируйте штрихкод для автоматической печати</p>
        
        <input type="text" 
               id="barcodeInput" 
               class="barcode-input" 
               placeholder="Отсканируйте штрихкод здесь..."
               autocomplete="off"
               autofocus>
        
        <div id="status" class="status hidden"></div>
        
        <div class="print-info">
            <h3>Информация о печати:</h3>
            <p>После сканирования штрихкода документ будет автоматически отправлен на печать.</p>
            <p>Убедитесь, что принтер подключен и готов к работе.</p>
        </div>
        
        <!-- Скрытый iframe для печати -->
        <iframe id="printFrame" class="hidden"></iframe>
    </div>

    <script>
        // Глобальные переменные
        let lastBarcode = '';
        let printTimeout;
        
        // Получаем элементы DOM
        const barcodeInput = document.getElementById('barcodeInput');
        const statusDiv = document.getElementById('status');
        const printFrame = document.getElementById('printFrame');
        
        // Функция для показа статуса
        function showStatus(message, type = 'success') {
            statusDiv.textContent = message;
            statusDiv.className = `status ${type}`;
            statusDiv.classList.remove('hidden');
            
            // Скрываем статус через 3 секунды
            setTimeout(() => {
                statusDiv.classList.add('hidden');
            }, 3000);
        }
        
        // Функция для создания содержимого для печати
        function createPrintContent(barcode) {
            const now = new Date();
            const dateStr = now.toLocaleDateString('ru-RU');
            const timeStr = now.toLocaleTimeString('ru-RU');
            
            return `
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <title>Печать штрихкода</title>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            margin: 20px;
                            font-size: 14px;
                        }
                        .header {
                            text-align: center;
                            border-bottom: 2px solid #000;
                            padding-bottom: 10px;
                            margin-bottom: 20px;
                        }
                        .barcode-info {
                            margin: 20px 0;
                            padding: 15px;
                            border: 1px solid #ccc;
                            background-color: #f9f9f9;
                        }
                        .barcode {
                            font-size: 24px;
                            font-weight: bold;
                            text-align: center;
                            margin: 10px 0;
                            padding: 10px;
                            background-color: #fff;
                            border: 1px solid #ddd;
                        }
                        .timestamp {
                            margin-top: 20px;
                            font-size: 12px;
                            color: #666;
                        }
                        @media print {
                            body { margin: 0; }
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>Документ по штрихкоду</h1>
                    </div>
                    
                    <div class="barcode-info">
                        <h3>Отсканированный штрихкод:</h3>
                        <div class="barcode">${barcode}</div>
                    </div>
                    
                    <div class="timestamp">
                        <p>Дата: ${dateStr}</p>
                        <p>Время: ${timeStr}</p>
                        <p>Оператор: ${navigator.userAgent}</p>
                    </div>
                    
                    <div class="no-print">
                        <button onclick="window.print()">Печать</button>
                        <button onclick="window.close()">Закрыть</button>
                    </div>
                </body>
                </html>
            `;
        }
        
        // Функция для автоматической печати
        function autoPrint(barcode) {
            try {
                // Создаем содержимое для печати
                const printContent = createPrintContent(barcode);
                
                // Загружаем содержимое в iframe
                printFrame.src = 'data:text/html;charset=utf-8,' + encodeURIComponent(printContent);
                
                // Ждем загрузки iframe и печатаем
                printFrame.onload = function() {
                    try {
                        // Небольшая задержка для полной загрузки
                        setTimeout(() => {
                            printFrame.contentWindow.print();
                            showStatus(`Штрихкод ${barcode} отправлен на печать`, 'success');
                        }, 500);
                    } catch (error) {
                        console.error('Ошибка при печати:', error);
                        showStatus('Ошибка при печати. Попробуйте еще раз.', 'error');
                    }
                };
                
            } catch (error) {
                console.error('Ошибка при создании документа для печати:', error);
                showStatus('Ошибка при создании документа для печати', 'error');
            }
        }
        
        // Обработчик ввода в поле штрихкода
        barcodeInput.addEventListener('input', function(e) {
            const barcode = e.target.value.trim();
            
            // Очищаем предыдущий таймаут
            if (printTimeout) {
                clearTimeout(printTimeout);
            }
            
            // Если введен штрихкод и он отличается от предыдущего
            if (barcode && barcode !== lastBarcode) {
                // Устанавливаем таймаут для обработки (на случай, если сканер еще вводит символы)
                printTimeout = setTimeout(() => {
                    lastBarcode = barcode;
                    
                    // Отправляем на печать
                    autoPrint(barcode);
                    
                    // Очищаем поле для следующего сканирования
                    setTimeout(() => {
                        barcodeInput.value = '';
                        barcodeInput.focus();
                    }, 1000);
                    
                }, 100); // Небольшая задержка для завершения ввода
            }
        });
        
        // Обработчик нажатия Enter (на случай ручного ввода)
        barcodeInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const barcode = e.target.value.trim();
                if (barcode && barcode !== lastBarcode) {
                    lastBarcode = barcode;
                    autoPrint(barcode);
                    
                    setTimeout(() => {
                        barcodeInput.value = '';
                        barcodeInput.focus();
                    }, 1000);
                }
            }
        });
        
        // Фокус на поле ввода при загрузке страницы
        window.addEventListener('load', function() {
            barcodeInput.focus();
        });
        
        // Обработчик потери фокуса (возвращаем фокус для удобства сканирования)
        barcodeInput.addEventListener('blur', function() {
            setTimeout(() => {
                barcodeInput.focus();
            }, 100);
        });
        
        // Обработчик ошибок печати
        window.addEventListener('error', function(e) {
            console.error('Ошибка:', e.error);
            showStatus('Произошла ошибка. Попробуйте еще раз.', 'error');
        });
    </script>
</body>
</html>