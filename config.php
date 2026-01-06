<?php
// config.php
session_start();

$DB_HOST = 'localhost';
$DB_NAME = 'academia_db';
$DB_USER = 'root';
$DB_PASS = ''; // coloque a senha do seu MySQL aqui

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}


$config['accesstoken'] = 'TEST-1544439477947057-111621-b122fd0e9ae009bb7f83256cebf7e78a-1334965323';
$config['url_notification_sdk'] = 'https://ophelia-nonmetalliferous-camelia.ngrok-free.dev/mp_webhook.php';
