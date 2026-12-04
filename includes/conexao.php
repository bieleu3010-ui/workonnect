<?php

$host = getenv('WORKONNECT_DB_HOST') ?: '127.0.0.1';
$porta = getenv('WORKONNECT_DB_PORT') ?: '3306';
$banco = getenv('WORKONNECT_DB_NAME') ?: 'workonnect';
$usuario = getenv('WORKONNECT_DB_USER') ?: 'root';
$senha = getenv('WORKONNECT_DB_PASSWORD') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$porta};dbname={$banco};charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $erro) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Não foi possível conectar ao banco de dados. Confira se o MySQL está iniciado.');
}
