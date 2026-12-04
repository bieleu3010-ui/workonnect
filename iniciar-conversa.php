<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/notificacoes.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: servicos.php');
    exit;
}

$servicoId = filter_input(INPUT_POST, 'servico_id', FILTER_VALIDATE_INT);
$token = (string) ($_POST['csrf_token'] ?? '');

if (!$servicoId || !isset($_SESSION['csrf_conversa'])
    || !hash_equals($_SESSION['csrf_conversa'], $token)) {
    header('Location: servicos.php');
    exit;
}

$consultaUsuario = $pdo->prepare('SELECT id, tipo_conta FROM usuarios WHERE id = :id');
$consultaUsuario->execute([':id' => $_SESSION['usuario_id']]);
$usuario = $consultaUsuario->fetch();

if (!$usuario || $usuario['tipo_conta'] !== 'cliente') {
    header('Location: servico.php?id=' . $servicoId);
    exit;
}

$consultaServico = $pdo->prepare(
    'SELECT id, usuario_id FROM servicos WHERE id = :id AND status = "ativo"'
);
$consultaServico->execute([':id' => $servicoId]);
$servico = $consultaServico->fetch();

if (!$servico) {
    header('Location: servicos.php');
    exit;
}

$criaConversa = $pdo->prepare(
    'INSERT INTO conversas (servico_id, cliente_id, freelancer_id)
     VALUES (:servico_id, :cliente_id, :freelancer_id)
     ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
);
$criaConversa->execute([
    ':servico_id' => $servico['id'],
    ':cliente_id' => $usuario['id'],
    ':freelancer_id' => $servico['usuario_id'],
]);

$conversaId = (int) $pdo->lastInsertId();
if ($criaConversa->rowCount() === 1) {
    criarNotificacao($pdo, (int) $servico['usuario_id'], 'pedido', 'Novo cliente interessado',
        'Um cliente iniciou uma conversa sobre seu servico.', 'chat.php?id=' . $conversaId);
}
$_SESSION['csrf_conversa'] = bin2hex(random_bytes(32));

header('Location: chat.php?id=' . $conversaId);
exit;
