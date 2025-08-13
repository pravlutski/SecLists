/**
 * JavaScript код для дополнительной вкладки "Оценка результата"
 * Добавляется в портал Битрикс24
 */

(function() {
    'use strict';
    
    // Конфигурация
    const CONFIG = {
        ratingScale: {
            0: { name: 'Полный провал', commentRequired: true, color: '#ff0000' },
            1: { name: 'Многократный перенос сроков, низкое качество', commentRequired: true, color: '#ff6600' },
            2: { name: 'Частичное соответствие запросу', commentRequired: true, color: '#ffcc00' },
            3: { name: 'Полное соответствие запросу', commentRequired: false, color: '#00cc00' },
            4: { name: 'Превышение ожиданий', commentRequired: false, color: '#006600' }
        },
        customFields: {
            rating: 'UF_TASK_RATING',
            ratingComment: 'UF_TASK_RATING_COMMENT',
            ratingDate: 'UF_TASK_RATING_DATE',
            ratingUser: 'UF_TASK_RATING_USER'
        }
    };
    
    // Основной класс для работы с оценкой задач
    class TaskRatingTab {
        constructor() {
            this.taskId = null;
            this.currentRating = null;
            this.init();
        }
        
        init() {
            // Ждем загрузки страницы
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.setupTab());
            } else {
                this.setupTab();
            }
        }
        
        setupTab() {
            // Проверяем, что мы на странице задачи
            if (!this.isTaskPage()) {
                return;
            }
            
            this.taskId = this.getTaskId();
            if (!this.taskId) {
                return;
            }
            
            // Добавляем вкладку
            this.addRatingTab();
            
            // Загружаем текущую оценку
            this.loadCurrentRating();
            
            // Обрабатываем события
            this.bindEvents();
        }
        
        isTaskPage() {
            return window.location.pathname.includes('/tasks/task/view/');
        }
        
        getTaskId() {
            const match = window.location.pathname.match(/\/tasks\/task\/view\/(\d+)/);
            return match ? match[1] : null;
        }
        
        addRatingTab() {
            // Находим контейнер вкладок
            const tabContainer = document.querySelector('.task-detail-tabs');
            if (!tabContainer) {
                return;
            }
            
            // Создаем вкладку
            const tab = document.createElement('div');
            tab.className = 'task-detail-tab';
            tab.innerHTML = `
                <div class="task-detail-tab-item" data-tab="rating">
                    <span class="task-detail-tab-item-text">Оценка результата</span>
                </div>
            `;
            
            // Создаем контент вкладки
            const tabContent = document.createElement('div');
            tabContent.className = 'task-detail-tab-content';
            tabContent.id = 'rating-tab-content';
            tabContent.style.display = 'none';
            tabContent.innerHTML = this.getRatingFormHTML();
            
            // Добавляем вкладку и контент
            tabContainer.appendChild(tab);
            tabContainer.parentNode.appendChild(tabContent);
        }
        
        getRatingFormHTML() {
            return `
                <div class="task-rating-form">
                    <div class="task-rating-header">
                        <h3>Оценка результата выполнения задачи</h3>
                        <p>Пожалуйста, оцените качество выполнения задачи по шкале от 0 до 4</p>
                    </div>
                    
                    <div class="task-rating-scale">
                        ${this.getRatingScaleHTML()}
                    </div>
                    
                    <div class="task-rating-comment" style="display: none;">
                        <label for="rating-comment">Комментарий к оценке:</label>
                        <textarea id="rating-comment" rows="4" placeholder="Укажите причину такой оценки..."></textarea>
                    </div>
                    
                    <div class="task-rating-actions">
                        <button type="button" class="ui-btn ui-btn-success" id="save-rating">Сохранить оценку</button>
                        <button type="button" class="ui-btn ui-btn-light-border" id="cancel-rating">Отмена</button>
                    </div>
                    
                    <div class="task-rating-current" style="display: none;">
                        <h4>Текущая оценка:</h4>
                        <div class="current-rating-info"></div>
                    </div>
                </div>
            `;
        }
        
        getRatingScaleHTML() {
            let html = '<div class="rating-scale-items">';
            
            for (let i = 0; i <= 4; i++) {
                const rating = CONFIG.ratingScale[i];
                html += `
                    <div class="rating-scale-item" data-rating="${i}">
                        <div class="rating-number" style="background-color: ${rating.color}">${i}</div>
                        <div class="rating-name">${rating.name}</div>
                        ${rating.commentRequired ? '<div class="rating-required">* требуется комментарий</div>' : ''}
                    </div>
                `;
            }
            
            html += '</div>';
            return html;
        }
        
        bindEvents() {
            // Обработка клика по вкладке
            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-tab="rating"]')) {
                    this.showRatingTab();
                }
            });
            
            // Обработка выбора оценки
            document.addEventListener('click', (e) => {
                const ratingItem = e.target.closest('.rating-scale-item');
                if (ratingItem) {
                    this.selectRating(parseInt(ratingItem.dataset.rating));
                }
            });
            
            // Обработка кнопок
            document.addEventListener('click', (e) => {
                if (e.target.id === 'save-rating') {
                    this.saveRating();
                } else if (e.target.id === 'cancel-rating') {
                    this.cancelRating();
                }
            });
            
            // Обработка изменения комментария
            document.addEventListener('input', (e) => {
                if (e.target.id === 'rating-comment') {
                    this.validateForm();
                }
            });
        }
        
        showRatingTab() {
            // Скрываем все вкладки
            document.querySelectorAll('.task-detail-tab-content').forEach(content => {
                content.style.display = 'none';
            });
            
            // Показываем вкладку оценки
            const ratingContent = document.getElementById('rating-tab-content');
            if (ratingContent) {
                ratingContent.style.display = 'block';
            }
            
            // Обновляем активную вкладку
            document.querySelectorAll('.task-detail-tab-item').forEach(item => {
                item.classList.remove('active');
            });
            
            const ratingTab = document.querySelector('[data-tab="rating"]');
            if (ratingTab) {
                ratingTab.classList.add('active');
            }
        }
        
        selectRating(rating) {
            this.currentRating = rating;
            
            // Обновляем визуальное состояние
            document.querySelectorAll('.rating-scale-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            const selectedItem = document.querySelector(`[data-rating="${rating}"]`);
            if (selectedItem) {
                selectedItem.classList.add('selected');
            }
            
            // Показываем/скрываем поле комментария
            const commentField = document.querySelector('.task-rating-comment');
            if (CONFIG.ratingScale[rating].commentRequired) {
                commentField.style.display = 'block';
            } else {
                commentField.style.display = 'none';
            }
            
            this.validateForm();
        }
        
        validateForm() {
            const saveButton = document.getElementById('save-rating');
            const commentField = document.getElementById('rating-comment');
            
            if (!this.currentRating) {
                saveButton.disabled = true;
                return false;
            }
            
            if (CONFIG.ratingScale[this.currentRating].commentRequired && !commentField.value.trim()) {
                saveButton.disabled = true;
                return false;
            }
            
            saveButton.disabled = false;
            return true;
        }
        
        async saveRating() {
            if (!this.validateForm()) {
                return;
            }
            
            const comment = document.getElementById('rating-comment').value.trim();
            
            try {
                // Отправляем оценку через API
                const response = await this.sendRatingToAPI(this.currentRating, comment);
                
                if (response.success) {
                    this.showSuccessMessage('Оценка успешно сохранена');
                    this.loadCurrentRating();
                } else {
                    this.showErrorMessage('Ошибка при сохранении оценки: ' + response.error);
                }
                
            } catch (error) {
                this.showErrorMessage('Ошибка при сохранении оценки: ' + error.message);
            }
        }
        
        async sendRatingToAPI(rating, comment) {
            // Здесь должен быть вызов вашего API для сохранения оценки
            // Пример реализации:
            
            const data = {
                taskId: this.taskId,
                rating: rating,
                comment: comment,
                userId: BX.message('USER_ID')
            };
            
            const response = await fetch('/bitrix24-task-rating/api/save_rating.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
            
            return await response.json();
        }
        
        cancelRating() {
            // Сбрасываем форму
            this.currentRating = null;
            document.querySelectorAll('.rating-scale-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            document.getElementById('rating-comment').value = '';
            document.querySelector('.task-rating-comment').style.display = 'none';
            document.getElementById('save-rating').disabled = true;
        }
        
        async loadCurrentRating() {
            try {
                // Загружаем текущую оценку через API
                const response = await this.getCurrentRatingFromAPI();
                
                if (response.success && response.rating) {
                    this.showCurrentRating(response.rating);
                }
                
            } catch (error) {
                console.error('Ошибка при загрузке текущей оценки:', error);
            }
        }
        
        async getCurrentRatingFromAPI() {
            const response = await fetch(`/bitrix24-task-rating/api/get_rating.php?taskId=${this.taskId}`);
            return await response.json();
        }
        
        showCurrentRating(ratingData) {
            const currentRatingDiv = document.querySelector('.task-rating-current');
            const currentRatingInfo = document.querySelector('.current-rating-info');
            
            if (currentRatingDiv && currentRatingInfo) {
                currentRatingInfo.innerHTML = `
                    <div class="current-rating-item">
                        <strong>Оценка:</strong> ${ratingData.rating} - ${CONFIG.ratingScale[ratingData.rating].name}
                    </div>
                    ${ratingData.comment ? `<div class="current-rating-item"><strong>Комментарий:</strong> ${ratingData.comment}</div>` : ''}
                    <div class="current-rating-item">
                        <strong>Дата оценки:</strong> ${ratingData.date}
                    </div>
                    <div class="current-rating-item">
                        <strong>Оценил:</strong> ${ratingData.user}
                    </div>
                `;
                
                currentRatingDiv.style.display = 'block';
            }
        }
        
        showSuccessMessage(message) {
            // Показываем уведомление об успехе
            if (window.BX && BX.bitrix_system) {
                BX.bitrix_system.ShowMessage({
                    content: message,
                    type: 'success'
                });
            } else {
                alert(message);
            }
        }
        
        showErrorMessage(message) {
            // Показываем уведомление об ошибке
            if (window.BX && BX.bitrix_system) {
                BX.bitrix_system.ShowMessage({
                    content: message,
                    type: 'error'
                });
            } else {
                alert(message);
            }
        }
    }
    
    // Инициализация при загрузке страницы
    new TaskRatingTab();
    
})();