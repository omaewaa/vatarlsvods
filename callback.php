<?php
require_once 'config.php';

// Для отладки
echo "<pre>";
echo "GET параметры:\n";
print_r($_GET);
echo "\nСессия:\n";
print_r($_SESSION);
echo "</pre>";

// Проверка наличия кода авторизации
if (empty($_GET['code'])) {
    die('Код авторизации не получен от Twitch.');
}

// Проверка состояния для защиты от CSRF
if (empty($_GET['state'])) {
    die('State параметр не получен от Twitch.');
}

if (empty($_SESSION['oauth2_state'])) {
    die('State параметр не найден в сессии. Возможно, сессия была потеряна.');
}

if ($_GET['state'] !== $_SESSION['oauth2_state']) {
    echo "Ожидаемый state: " . $_SESSION['oauth2_state'] . "\n";
    echo "Полученный state: " . $_GET['state'] . "\n";
    die('Неверный state параметр. Возможно, сессия устарела.');
}

// Получение access token
$tokenUrl = 'https://id.twitch.tv/oauth2/token';
$tokenData = [
    'client_id' => TWITCH_CLIENT_ID,
    'client_secret' => TWITCH_CLIENT_SECRET,
    'code' => $_GET['code'],
    'grant_type' => 'authorization_code',
    'redirect_uri' => TWITCH_REDIRECT_URI
];

$ch = curl_init($tokenUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die('Ошибка получения токена: HTTP код ' . $httpCode . '. Ответ: ' . $response);
}

$tokenInfo = json_decode($response, true);

if (!isset($tokenInfo['access_token'])) {
    die('Ошибка получения токена: ' . $response);
}

// Получение информации о пользователе
$userUrl = 'https://api.twitch.tv/helix/users';
$ch = curl_init($userUrl);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Client-ID: ' . TWITCH_CLIENT_ID,
    'Authorization: Bearer ' . $tokenInfo['access_token']
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die('Ошибка получения данных пользователя: HTTP код ' . $httpCode);
}

$userData = json_decode($response, true);

if (!isset($userData['data'][0])) {
    die('Ошибка получения данных пользователя: ' . $response);
}

$twitchUser = $userData['data'][0];

// Сохранение пользователя в нашей системе
$users = json_decode(file_get_contents('data/users.json'), true) ?? [];
$userExists = false;

foreach ($users as &$user) {
    if ($user['twitch_id'] == $twitchUser['id']) {
        $userExists = true;
        $user['access_token'] = $tokenInfo['access_token'];
        $user['refresh_token'] = $tokenInfo['refresh_token'] ?? '';
        break;
    }
}

if (!$userExists) {
    $newUser = [
        'twitch_id' => $twitchUser['id'],
        'login' => $twitchUser['login'],
        'display_name' => $twitchUser['display_name'],
        'profile_image' => $twitchUser['profile_image_url'],
        'access_token' => $tokenInfo['access_token'],
        'refresh_token' => $tokenInfo['refresh_token'] ?? '',
        'created_at' => date('Y-m-d H:i:s'),
        'is_admin' => count($users) === 0
    ];
    $users[] = $newUser;
}

file_put_contents('data/users.json', json_encode($users, JSON_PRETTY_PRINT));

// Сохранение пользователя в сессии
$_SESSION['user'] = [
    'twitch_id' => $twitchUser['id'],
    'login' => $twitchUser['login'],
    'display_name' => $twitchUser['display_name'],
    'profile_image' => $twitchUser['profile_image_url'],
    'is_admin' => $users[count($users)-1]['is_admin']
];

// Очистка state из сессии
unset($_SESSION['oauth2_state']);

// Перенаправление на главную страницу
header('Location: index.php');
exit;