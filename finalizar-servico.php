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
    header('Location: pedidos.php');
    exit;
}

$conversaId = filter_input(INPUT_POST, 'conversa_id', FILTER_VALIDATE_INT);
$token = (string) ($_POST['csrf_token'] ?? '');

if (!$conversaId || !isset($_SESSION['csrf_chat'])
    || !hash_equals($_SESSION['csrf_chat'], $token)) {
    header('Location: pedidos.php');
    exit;
}

$consultaConversa = $pdo->prepare(
    'SELECT c.id, c.status_pedido, c.freelancer_id, c.cliente_id, s.preco
     FROM conversas c
     INNER JOIN servicos s ON s.id = c.servico_id
     WHERE c.id = :id AND c.freelancer_id = :freelancer_id'
);
$consultaConversa->execute([
    ':id' => $conversaId,
    ':freelancer_id' => $_SESSION['usuario_id'],
]);
$conversa = $consultaConversa->fetch();

if (!$conversa) {
    header('Location: pedidos.php');
    exit;
}

if ($conversa['status_pedido'] === 'em_conversa') {
    try {
        $pdo->beginTransaction();

        $finaliza = $pdo->prepare(
            'UPDATE conversas
             SET status_pedido = "aguardando_pagamento",
                 valor_acordado = :valor,
                 finalizado_em = CURRENT_TIMESTAMP,
                 atualizada_em = CURRENT_TIMESTAMP
             WHERE id = :id AND status_pedido = "em_conversa"'
        );
        $finaliza->execute([
            ':valor' => $conversa['preco'],
            ':id' => $conversaId,
        ]);

        if ($finaliza->rowCount() > 0) {
            $mensagem = $pdo->prepare(
                'INSERT INTO mensagens (conversa_id, remetente_id, mensagem)
                 VALUES (:conversa_id, :remetente_id, :mensagem)'
            );
            $mensagem->execute([
                ':conversa_id' => $conversaId,
                ':remetente_id' => $_SESSION['usuario_id'],
                ':mensagem' => 'Serviço finalizado. O pagamento simulado já está disponível para o cliente.',
            ]);
            criarNotificacao($pdo, (int) $conversa['cliente_id'], 'pagamento',
                'Serviço finalizado', 'O freelancer finalizou o serviço. O pagamento simulado está disponível.',
                'pagamento.php?conversa=' . $conversaId);
        }

        $pdo->commit();
    } catch (PDOException $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['erro_finalizacao'][$conversaId] = 'Não foi possível finalizar o serviço. Tente novamente.';
    }
}

header('Location: chat.php?id=' . $conversaId);
exit;
