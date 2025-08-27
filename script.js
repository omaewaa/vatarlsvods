// Основная функциональность Drag & Drop
document.addEventListener('DOMContentLoaded', function() {
    // Инициализация drag and drop для редактирования тиров
    if (document.querySelector('.edit-container')) {
        const imageItems = document.querySelectorAll('.image-item');
        const categoryAreas = document.querySelectorAll('.tier-category');
        
        imageItems.forEach(item => {
            item.setAttribute('draggable', true);
            
            item.addEventListener('dragstart', function(e) {
                e.dataTransfer.setData('text/plain', this.getAttribute('data-image'));
            });
        });
        
        categoryAreas.forEach(area => {
            area.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.classList.add('drag-over');
            });
            
            area.addEventListener('dragleave', function() {
                this.classList.remove('drag-over');
            });
            
            area.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('drag-over');
                
                const imageName = e.dataTransfer.getData('text/plain');
                const categoryIndex = this.getAttribute('data-category');
                
                // Отправка данных на сервер
                const formData = new FormData();
                formData.append('image', imageName);
                formData.append('category', categoryIndex);
                
                fetch('update_category.php?id=' + getParameterByName('id'), {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Ошибка: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
            });
        });
    }
    
    // Функция для получения параметров из URL
    function getParameterByName(name) {
        const url = new URL(window.location.href);
        return url.searchParams.get(name);
    }
});