<?php
session_start();
require_once 'config.php';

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
    if ($tier['id'] === $tier_id && $tier['approved']) {
        $current_tier = $tier;
        break;
    }
}

// Если тир не найден или не одобрен
if (!$current_tier) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($current_tier['title']) ?> - Tier Maker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><?= htmlspecialchars($current_tier['title']) ?></h1>
        <nav>
            <a href="index.php">На главную</a>
            <?php if (isset($_SESSION['user']) && $_SESSION['user']['twitch_id'] === $current_tier['author_id']): ?>
                <a href="edit.php?id=<?= $tier_id ?>">Редактировать</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <div class="view-tier">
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
            
            <div class="tier-info">
                <p>Автор: <?= htmlspecialchars($current_tier['author_name']) ?></p>
                <p>Создан: <?= date('d.m.Y H:i', strtotime($current_tier['created_at'])) ?></p>
            </div>
        </div>
    </main>
</body>
</html>