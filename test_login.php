<?php
// Простой тест авторизации без сложных сессий
$client_id = "cu0bk3ajfaxobajx8fdg3ro0nin4a3";
$redirect_uri = "http://localhost/tear/simple_callback.php";
$state = bin2hex(random_bytes(16));

// Сохраняем state в файл вместо сессии
file_put_contents("data/state_$state.txt", $state);

// Формирование URL для авторизации Twitch
$authUrl = 'https://id.twitch.tv/oauth2/authorize?' . http_build_query([
    'client_id' => $client_id,
    'redirect_uri' => $redirect_uri,
    'response_type' => 'code',
    'scope' => 'user:read:email',
    'state' => $state,
    'force_verify' => 'false'
]);

// Перенаправление на Twitch для авторизации
header('Location: ' . $authUrl);
exit;