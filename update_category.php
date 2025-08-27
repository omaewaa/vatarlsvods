<?php
session_start();
require_once 'config.php';

// Проверка авторизации
if (!isset($_SESSION['user'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

// Получение ID тира
$tier_id = $_GET['id'] ?? null;
if (!$tier_id) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID тира не указан']);
    exit;
}

// Получение данных
$image_name = $_POST['image'] ?? null;
$category_index = $_POST['category'] ?? null;

if (!$image_name || $category_index === null) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Данные не переданы']);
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

// Проверка прав доступа
if (!$current_tier || $current_tier['author_id'] !== $_SESSION['user']['twitch_id']) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Нет доступа']);
    exit;
}

// Обновление категории изображения
foreach ($current_tier['images'] as &$image) {
    if ($image['name'] === $image_name) {
        // Удаляем изображение из старой категории
        foreach ($current_tier['categories'] as &$category) {
            if (($key = array_search($image_name, $category['images'])) !== false) {
                unset($category['images'][$key]);
                // Переиндексация массива
                $category['images'] = array_values($category['images']);
            }
        }
        
        // Добавляем в новую категорию
        $current_tier['categories'][$category_index]['images'][] = $image_name;
        $image['category'] = intval($category_index);
        break;
    }
}

// Сохранение изменений
$tiers[$tier_index] = $current_tier;
file_put_contents('data/tiers.json', json_encode($tiers, JSON_PRETTY_PRINT));

header('Content-Type: application/json');
echo json_encode(['success' => true]);