<?php
// Включить подробное логирование ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Настройки Twitch
define('TWITCH_CLIENT_ID', 'cu0bk3ajfaxobajx8fdg3ro0nin4a3');
define('TWITCH_CLIENT_SECRET', 'dkchwswrb49msbf2h3giy1c3e52wri');
define('TWITCH_REDIRECT_URI', 'http://localhost/tear/callback.php');

// Настройки сессии (только если сессия еще не начата)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path' => '/',
        'domain' => 'localhost',
        'secure' => false,    // false для localhost
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    session_start();
}

// Создание папок, если их нет
if (!file_exists('data')) {
    mkdir('data', 0777, true);
}
if (!file_exists('images')) {
    mkdir('images', 0777, true);
}

// Инициализация файлов данных, если их нет
if (!file_exists('data/users.json')) {
    file_put_contents('data/users.json', json_encode([]));
}
if (!file_exists('data/tiers.json')) {
    file_put_contents('data/tiers.json', json_encode([]));
}