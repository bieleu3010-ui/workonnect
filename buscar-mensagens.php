<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/includes/conexao.php';

function responder(array $dados, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    responder(['erro' => 'Sua sessao expirou.'], 401);
}

$conversaId = filter_input(INPUT_GET, 'conversa_id', FILTER_VALIDATE_INT);
$depoisDe = filter_input(INPUT_GET, 'depois_de', FILTER_VALIDATE_INT) ?: 0;

if (!$conversaId) {
    responder(['erro' => 'Conversa invalida.'], 422);
}

$consultaConversa = $pdo->prepare(
    'SELECT id FROM conversas
     WHERE id = :id AND (cliente_id = :cliente_id OR freelancer_id = :freelancer_id)'
);
$consultaConversa->execute([
    ':id' => $conversaId,
    ':cliente_id' => $_SESSION['usuario_id'],
    ':freelancer_id' => $_SESSION['usuario_id'],
]);

if (!$consultaConversa->fetch()) {
    responder(['erro' => 'Conversa nao encontrada.'], 404);
}

$consultaMensagens = $pdo->prepare(
    'SELECT id, remetente_id, mensagem, DATE_FORMAT(enviada_em, "%H:%i") AS horario
     FROM mensagens
     WHERE conversa_id = :conversa_id AND id > :depois_de
     ORDER BY id ASC'
);
$consultaMensagens->bindValue(':conversa_id', $conversaId, PDO::PARAM_INT);
$consultaMensagens->bindValue(':depois_de', $depoisDe, PDO::PARAM_INT);
$consultaMensagens->execute();
$mensagens = [];

foreach ($consultaMensagens->fetchAll() as $mensagem) {
    $mensagens[] = [
        'id' => (int) $mensagem['id'],
        'mensagem' => $mensagem['mensagem'],
        'horario' => $mensagem['horario'],
        'propria' => (int) $mensagem['remetente_id'] === (int) $_SESSION['usuario_id'],
    ];
}

$marcaLidas = $pdo->prepare(
    'UPDATE mensagens
     SET lida_em = CURRENT_TIMESTAMP
     WHERE conversa_id = :conversa_id
       AND remetente_id <> :usuario_id
       AND lida_em IS NULL'
);
$marcaLidas->execute([
    ':conversa_id' => $conversaId,
    ':usuario_id' => $_SESSION['usuario_id'],
]);

responder(['mensagens' => $mensagens]);
