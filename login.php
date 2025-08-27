<?php
require_once 'config.php';

// Очистка предыдущей сессии (для отладки)
session_unset();

// Генерация случайного состояния для защиты от CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['oauth2_state'] = $state;

// Сохраняем сессию сразу
session_write_close();

// Формирование URL для авторизации Twitch
$authUrl = 'https://id.twitch.tv/oauth2/authorize?' . http_build_query([
    'client_id' => TWITCH_CLIENT_ID,
    'redirect_uri' => TWITCH_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'user:read:email',
    'state' => $state,
    'force_verify' => 'false'
]);

// Перенаправление на Twitch для авторизации
header('Location: ' . $authUrl);
exit;