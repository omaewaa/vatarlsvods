<?php
// Тест сессий
session_set_cookie_params([
    'lifetime' => 3600,
    'path' => '/',
    'domain' => 'localhost',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

if (empty($_SESSION['test'])) {
    $_SESSION['test'] = time();
    echo "Сессия создана: " . $_SESSION['test'];
} else {
    echo "Сессия работает: " . $_SESSION['test'];
}

echo "<br>Session ID: " . session_id();
echo "<br><a href='session_test.php'>Обновить</a>";