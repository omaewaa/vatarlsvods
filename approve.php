<?php
session_start();
require_once 'config.php';

// Проверка прав администратора
if (!isset($_SESSION['user']) || !$_SESSION['user']['is_admin']) {
    header('Location: index.php');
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
$tier_index = null;

// Поиск тира
foreach ($tiers as $index => $tier) {
    if ($tier['id'] === $tier_id) {
        $current_tier = $tier;
        $tier_index = $index;
        break;
    }
}

// Если тир не найден
if (!$current_tier) {
    header('Location: index.php');
    exit;
}

// Обработка одобрения/отклонения
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve'])) {
        $tiers[$tier_index]['approved'] = true;
        file_put_contents('data/tiers.json', json_encode($tiers, JSON_PRETTY_PRINT));
        header('Location: index.php');
        exit;
    } elseif (isset($_POST['reject'])) {
        // Удаление тира
        array_splice($tiers, $tier_index, 1);
        file_put_contents('data/tiers.json', json_encode($tiers, JSON_PRETTY_PRINT));
        
        // Удаление папки с изображениями
        $dir = 'images/' . $tier_id;
        if (file_exists($dir)) {
            array_map('unlink', glob("$dir/*.*"));
            rmdir($dir);
        }
        
        header('Location: index.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Модерация - Tier Maker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Модерация тира</h1>
        <nav>
            <a href="index.php">На главную</a>
        </nav>
    </header>

    <main>
        <h2><?= htmlspecialchars($current_tier['title']) ?></h2>
        <p>Автор: <?= htmlspecialchars($current_tier['author_name']) ?></p>
        <p>Создан: <?= date('d.m.Y H:i', strtotime($current_tier['created_at'])) ?></p>
        
        <div class="tier-board">
            <?php foreach ($current_tier['categories'] as $category): ?>
                <div class="tier-category">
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
                                <div class="image-item">
                                    <img src="images/<?= $tier_id ?>/<?= $image_name ?>" alt="<?= htmlspecialchars($image_data['original_name']) ?>">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <form method="POST" class="moderation-form">
            <button type="submit" name="approve" class="approve-btn">Одобрить</button>
            <button type="submit" name="reject" class="reject-btn">Отклонить</button>
        </form>
    </main>
</body>
</html>