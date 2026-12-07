<?php
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'techstore';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

// Configurações da API de frete (ex.: Melhor Envio) e CEP de origem
define('FRETE_CEP_ORIGEM', preg_replace('/\D/', '', getenv('FRETE_CEP_ORIGEM') ?: '39400000'));
define('MELHOR_ENVIO_TOKEN', getenv('MELHOR_ENVIO_TOKEN') ?: 'lg3hueUey41ZagSpewrhlXjatCoBSInbZyouF5UO');
define('MELHOR_ENVIO_URL', getenv('MELHOR_ENVIO_URL') ?: 'https://sandbox.melhorenvio.com.br/api/v2/me/shipment/calculate');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
