<?php
session_start();
require_once 'config.php';

// Загрузка данных о тирах
$tiers = json_decode(file_get_contents('data/tiers.json'), true) ?? [];
$approved_tiers = array_filter($tiers, function($tier) {
    return $tier['approved'] == true;
});
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tier Maker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Tier Maker</h1>
        <nav>
            <?php if (isset($_SESSION['user'])): ?>
                <a href="create.php">Создать тир</a>
                <a href="logout.php">Выйти (<?= $_SESSION['user']['display_name'] ?>)</a>
            <?php else: ?>
                <a href="login.php">Войти через Twitch</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <h2>Одобренные тиры</h2>
        <div class="tiers-list">
            <?php if (count($approved_tiers) > 0): ?>
                <?php foreach ($approved_tiers as $tier): ?>
                    <div class="tier-card">
                        <h3><?= htmlspecialchars($tier['title']) ?></h3>
                        <p>Автор: <?= htmlspecialchars($tier['author_name']) ?></p>
                        <a href="view.php?id=<?= $tier['id'] ?>">Смотреть</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Пока нет одобренных тиров.</p>
            <?php endif; ?>
        </div>

        <?php if (isset($_SESSION['user']) && $_SESSION['user']['is_admin']): ?>
            <h2>Требуют модерации</h2>
            <div class="tiers-list">
                <?php
                $unapproved_tiers = array_filter($tiers, function($tier) {
                    return $tier['approved'] == false;
                });
                ?>
                <?php if (count($unapproved_tiers) > 0): ?>
                    <?php foreach ($unapproved_tiers as $tier): ?>
                        <div class="tier-card">
                            <h3><?= htmlspecialchars($tier['title']) ?></h3>
                            <p>Автор: <?= htmlspecialchars($tier['author_name']) ?></p>
                            <a href="approve.php?id=<?= $tier['id'] ?>">Модерировать</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Нет тиров, требующих модерации.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="script.js"></script>
</body>
</html>