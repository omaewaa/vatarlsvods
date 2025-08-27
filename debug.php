<?php
require_once 'config.php';

echo "<h2>Сессия:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>GET параметры:</h2>";
echo "<pre>";
print_r($_GET);
echo "</pre>";

echo "<h2>Конфигурация Twitch:</h2>";
echo "Client ID: " . TWITCH_CLIENT_ID . "<br>";
echo "Redirect URI: " . TWITCH_REDIRECT_URI . "<br>";

echo '<h2><a href="login.php">Попробовать войти снова</a></h2>';