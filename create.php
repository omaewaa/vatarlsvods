<?php
session_start();
require_once 'config.php';

// Проверка авторизации
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Обработка формы создания тира
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $categories = $_POST['categories'];
    
    if (!empty($title) && !empty($categories)) {
        // Загрузка данных о тирах
        $tiers = json_decode(file_get_contents('data/tiers.json'), true) ?? [];
        
        // Создание нового тира
        $newTier = [
            'id' => uniqid(),
            'title' => $title,
            'author_id' => $_SESSION['user']['twitch_id'],
            'author_name' => $_SESSION['user']['display_name'],
            'categories' => [],
            'images' => [],
            'created_at' => date('Y-m-d H:i:s'),
            'approved' => false
        ];
        
        // Добавление категорий
        foreach ($categories as $category) {
            if (!empty(trim($category))) {
                $newTier['categories'][] = [
                    'name' => trim($category),
                    'images' => []
                ];
            }
        }
        
        // Сохранение
        $tiers[] = $newTier;
        file_put_contents('data/tiers.json', json_encode($tiers, JSON_PRETTY_PRINT));
        
        // Создание папки для изображений
        mkdir('images/' . $newTier['id'], 0777, true);
        
        // Перенаправление на страницу редактирования
        header('Location: edit.php?id=' . $newTier['id']);
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать тир - Tier Maker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Создать новый тир</h1>
        <nav>
            <a href="index.php">На главную</a>
            <a href="logout.php">Выйти (<?= $_SESSION['user']['display_name'] ?>)</a>
        </nav>
    </header>

    <main>
        <form method="POST" class="tier-form">
            <div class="form-group">
                <label for="title">Название тира:</label>
                <input type="text" id="title" name="title" required>
            </div>
            
            <div class="form-group">
                <label>Категории (например: S, A, B, C, D):</label>
                <div id="categories">
                    <input type="text" name="categories[]" placeholder="Название категории">
                </div>
                <button type="button" id="add-category">+ Добавить категорию</button>
            </div>
            
            <button type="submit">Создать тир</button>
        </form>
    </main>

    <script>
        // Добавление полей для категорий
        document.getElementById('add-category').addEventListener('click', function() {
            const categoriesDiv = document.getElementById('categories');
            const newInput = document.createElement('input');
            newInput.type = 'text';
            newInput.name = 'categories[]';
            newInput.placeholder = 'Название категории';
            categoriesDiv.appendChild(newInput);
        });
    </script>
</body>
</html>