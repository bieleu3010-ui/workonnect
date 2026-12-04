<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/autenticacao.php';

$usuario = usuarioAutenticado($pdo);
exigirFreelancer($usuario);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: meus-servicos.php');
    exit;
}

$id = filter_input(INPUT_POST, 'servico_id', FILTER_VALIDATE_INT);
$acao = (string) ($_POST['acao'] ?? '');
$token = (string) ($_POST['csrf_token'] ?? '');
$acoes = [
    'pausar' => ['pausado', 'Serviço pausado.'],
    'ativar' => ['ativo', 'Serviço reativado.'],
    'excluir' => ['excluido', 'Serviço excluído.'],
];

if (!$id || !isset($acoes[$acao], $_SESSION['csrf_gerenciar_servico'])
    || !hash_equals($_SESSION['csrf_gerenciar_servico'], $token)) {
    $_SESSION['resultado_servico'] = ['erro', 'Não foi possível validar a ação. Tente novamente.'];
    header('Location: meus-servicos.php', true, 303);
    exit;
}

[$status, $mensagem] = $acoes[$acao];

try {
    $consulta = $pdo->prepare(
        'UPDATE servicos SET status = :status
         WHERE id = :id AND usuario_id = :usuario AND status <> "excluido"'
    );
    $consulta->execute([':status' => $status, ':id' => $id, ':usuario' => $usuario['id']]);
    $_SESSION['resultado_servico'] = $consulta->rowCount() > 0
        ? ['sucesso', $mensagem]
        : ['erro', 'Nenhuma alteração foi aplicada ao serviço.'];
} catch (PDOException $erro) {
    $_SESSION['resultado_servico'] = ['erro', 'Não foi possível alterar o serviço. Tente novamente.'];
}

header('Location: meus-servicos.php', true, 303);
exit;
