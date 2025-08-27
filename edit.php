<?php
session_start();
require_once 'config.php';

// Проверка авторизации
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Получение ID тира
$tier_id = $_GET['id'] ?? null;
if (!$tier_id) {
    header('Location: index.php');
    exit;
}

// Загрузка данных о тирах
$tiers = json_decode(file_get_contents('data/tiers.json'), true) ?? [];
$current_tier = null;

// Поиск тира
foreach ($tiers as $tier) {
    if ($tier['id'] === $tier_id) {
        $current_tier = $tier;
        break;
    }
}

// Проверка прав доступа
if (!$current_tier || $current_tier['author_id'] !== $_SESSION['user']['twitch_id']) {
    header('Location: index.php');
    exit;
}

// Обработка загрузки изображений
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['images'])) {
    $upload_dir = 'images/' . $tier_id . '/';
    
    foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
            $file_name = basename($_FILES['images']['name'][$key]);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $new_file_name = uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($tmp_name, $file_path)) {
                // Добавление изображения в данные тира
                $current_tier['images'][] = [
                    'name' => $new_file_name,
                    'original_name' => $file_name,
                    'category' => null
                ];
            }
        }
    }
    
    // Обновление данных тира
    foreach ($tiers as &$tier) {
        if ($tier['id'] === $tier_id) {
            $tier = $current_tier;
            break;
        }
    }
    
    file_put_contents('data/tiers.json', json_encode($tiers, JSON_PRETTY_PRINT));
}

// Обработка удаления изображения
if (isset($_GET['delete_image'])) {
    $image_name = $_GET['delete_image'];
    $image_path = 'images/' . $tier_id . '/' . $image_name;
    
    if (file_exists($image_path)) {
        unlink($image_path);
        
        // Удаление изображения из данных
        foreach ($current_tier['images'] as $key => $image) {
            if ($image['name'] === $image_name) {
                unset($current_tier['images'][$key]);
                break;
            }
        }
        
        // Обновление данных
        foreach ($tiers as &$tier) {
            if ($tier['id'] === $tier_id) {
                $tier = $current_tier;
                break;
            }
        }
        
        file_put_contents('data/tiers.json', json_encode($tiers, JSON_PRETTY_PRINT));
        
        // Перенаправление для обновления страницы
        header('Location: edit.php?id=' . $tier_id);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать тир - Tier Maker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Редактировать: <?= htmlspecialchars($current_tier['title']) ?></h1>
        <nav>
            <a href="index.php">На главную</a>
            <a href="view.php?id=<?= $tier_id ?>">Просмотр</a>
            <a href="logout.php">Выйти (<?= $_SESSION['user']['display_name'] ?>)</a>
        </nav>
    </header>

    <main>
        <div class="edit-container">
            <div class="upload-section">
                <h2>Загрузить изображения</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="images[]" multiple accept="image/*">
                    <button type="submit">Загрузить</button>
                </form>
            </div>
            
            <div class="images-section">
                <h2>Доступные изображения</h2>
                <div class="images-list">
                    <?php foreach ($current_tier['images'] as $image): ?>
                        <?php if ($image['category'] === null): ?>
                            <div class="image-item" data-image="<?= $image['name'] ?>">
                                <img src="images/<?= $tier_id ?>/<?= $image['name'] ?>" alt="<?= htmlspecialchars($image['original_name']) ?>">
                                <button class="delete-image" data-image="<?= $image['name'] ?>">×</button>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="tier-section">
                <h2>Тир</h2>
                <div class="tier-board">
                    <?php foreach ($current_tier['categories'] as $index => $category): ?>
                        <div class="tier-category" data-category="<?= $index ?>">
                            <h3><?= htmlspecialchars($category['name']) ?></h3>
                            <div class="category-images">
                                <?php foreach ($category['images'] as $image_name): ?>
                                    <?php 
                                    $image_data = null;
                                    foreach ($current_tier['images'] as $img) {
                                        if ($img['name'] === $image_name) {
                                            $image_data = $img;
                                            break;
                                        }
                                    }
                                    if ($image_data): ?>
                                        <div class="image-item" data-image="<?= $image_name ?>">
                                            <img src="images/<?= $tier_id ?>/<?= $image_name ?>" alt="<?= htmlspecialchars($image_data['original_name']) ?>">
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Удаление изображений
        document.querySelectorAll('.delete-image').forEach(button => {
            button.addEventListener('click', function() {
                const imageName = this.getAttribute('data-image');
                if (confirm('Удалить это изображение?')) {
                    window.location.href = 'edit.php?id=<?= $tier_id ?>&delete_image=' + imageName;
                }
            });
        });

        // Drag and Drop функциональность
        document.addEventListener('DOMContentLoaded', function() {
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
                    
                    // Отправка данных на сервер через AJAX
                    const formData = new FormData();
                    formData.append('image', imageName);
                    formData.append('category', categoryIndex);
                    
                    fetch('update_category.php?id=<?= $tier_id ?>', {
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
        });
    </script>
</body>
</html>