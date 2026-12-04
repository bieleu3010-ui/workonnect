<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/notificacoes.php';

function responder(array $dados, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    responder(['erro' => 'Sua sessao expirou. Entre novamente.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['erro' => 'Metodo nao permitido.'], 405);
}

$conversaId = filter_input(INPUT_POST, 'conversa_id', FILTER_VALIDATE_INT);
$mensagem = trim((string) ($_POST['mensagem'] ?? ''));
$token = (string) ($_POST['csrf_token'] ?? '');

if (!$conversaId || !isset($_SESSION['csrf_chat'])
    || !hash_equals($_SESSION['csrf_chat'], $token)) {
    responder(['erro' => 'Nao foi possivel validar a mensagem.'], 403);
}

if ($mensagem === '') {
    responder(['erro' => 'Digite uma mensagem.'], 422);
}

if (mb_strlen($mensagem) > 1000) {
    responder(['erro' => 'A mensagem deve ter no maximo 1000 caracteres.'], 422);
}

$consultaConversa = $pdo->prepare(
    'SELECT id, cliente_id, freelancer_id FROM conversas
     WHERE id = :id AND (cliente_id = :cliente_id OR freelancer_id = :freelancer_id)'
);
$consultaConversa->execute([
    ':id' => $conversaId,
    ':cliente_id' => $_SESSION['usuario_id'],
    ':freelancer_id' => $_SESSION['usuario_id'],
]);

$conversa = $consultaConversa->fetch();
if (!$conversa) {
    responder(['erro' => 'Conversa nao encontrada.'], 404);
}

try {
    $pdo->beginTransaction();

    $insereMensagem = $pdo->prepare(
        'INSERT INTO mensagens (conversa_id, remetente_id, mensagem)
         VALUES (:conversa_id, :remetente_id, :mensagem)'
    );
    $insereMensagem->execute([
        ':conversa_id' => $conversaId,
        ':remetente_id' => $_SESSION['usuario_id'],
        ':mensagem' => $mensagem,
    ]);

    $mensagemId = (int) $pdo->lastInsertId();
    $atualizaConversa = $pdo->prepare(
        'UPDATE conversas SET atualizada_em = CURRENT_TIMESTAMP WHERE id = :id'
    );
    $atualizaConversa->execute([':id' => $conversaId]);
    $destinatarioId = (int) $conversa['cliente_id'] === (int) $_SESSION['usuario_id']
        ? (int) $conversa['freelancer_id'] : (int) $conversa['cliente_id'];
    criarNotificacao($pdo, $destinatarioId, 'mensagem', 'Nova mensagem',
        mb_substr($mensagem, 0, 120), 'chat.php?id=' . $conversaId);
    $pdo->commit();

    responder([
        'id' => $mensagemId,
        'mensagem' => $mensagem,
        'horario' => date('H:i'),
        'propria' => true,
    ]);
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    responder(['erro' => 'Nao foi possivel enviar a mensagem.'], 500);
}
