<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/autenticacao.php';
require_once __DIR__ . '/includes/notificacoes.php';
require_once __DIR__ . '/includes/cabecalho.php';

$usuario = usuarioAutenticado($pdo);
exigirCliente($usuario);
$conversaId = filter_input(INPUT_GET, 'conversa', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'conversa_id', FILTER_VALIDATE_INT);
if (!$conversaId) { header('Location: painel-cliente.php'); exit; }

$consulta = $pdo->prepare(
    'SELECT c.id, c.servico_id, c.freelancer_id, c.status_pedido, s.titulo, u.nome AS freelancer_nome,
            a.id AS avaliacao_id
     FROM conversas c
     INNER JOIN servicos s ON s.id = c.servico_id
     INNER JOIN usuarios u ON u.id = c.freelancer_id
     LEFT JOIN avaliacoes a ON a.conversa_id = c.id
     WHERE c.id = :id AND c.cliente_id = :cliente_id'
);
$consulta->execute([':id' => $conversaId, ':cliente_id' => $usuario['id']]);
$pedido = $consulta->fetch();
if (!$pedido || $pedido['status_pedido'] !== 'pago') { header('Location: painel-cliente.php'); exit; }
if ($pedido['avaliacao_id']) { header('Location: servico.php?id=' . $pedido['servico_id']); exit; }

$_SESSION['csrf_avaliacao'] ??= bin2hex(random_bytes(32));
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nota = filter_input(INPUT_POST, 'nota', FILTER_VALIDATE_INT);
    $comentario = trim((string) ($_POST['comentario'] ?? ''));
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_avaliacao'], $token)) $erro = 'Formulário inválido. Atualize a página.';
    elseif (!$nota || $nota < 1 || $nota > 5) $erro = 'Escolha uma nota entre 1 e 5 estrelas.';
    elseif (mb_strlen($comentario) > 1000) $erro = 'O comentário deve ter no máximo 1000 caracteres.';
    if ($erro === '') {
        try {
            $insere = $pdo->prepare(
                'INSERT INTO avaliacoes (conversa_id, servico_id, cliente_id, freelancer_id, nota, comentario)
                 VALUES (:conversa, :servico, :cliente, :freelancer, :nota, :comentario)'
            );
            $insere->execute([
                ':conversa' => $pedido['id'], ':servico' => $pedido['servico_id'],
                ':cliente' => $usuario['id'], ':freelancer' => $pedido['freelancer_id'],
                ':nota' => $nota, ':comentario' => $comentario !== '' ? $comentario : null,
            ]);
            criarNotificacao($pdo, (int) $pedido['freelancer_id'], 'avaliacao', 'Nova avaliação',
                $usuario['nome'] . ' avaliou seu serviço com ' . $nota . ' estrelas.',
                'servico.php?id=' . $pedido['servico_id']);
            header('Location: servico.php?id=' . $pedido['servico_id'] . '&avaliado=1'); exit;
        } catch (PDOException $e) { $erro = 'Não foi possível registrar a avaliação.'; }
    }
}
$naoLidas = contarNotificacoesNaoLidas($pdo, (int) $usuario['id']);
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Avaliar serviço - Workonnect</title><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>"></head>
<body class="dashboard-body"><?php renderizarCabecalho($usuario, 'painel', $naoLidas); ?>
<main class="compact-page"><section class="form-tool"><span class="eyebrow">Pedido concluído</span><h2>Avalie o serviço</h2><p><?= h($pedido['titulo']) ?>, por <?= h($pedido['freelancer_nome']) ?></p>
<form method="POST" class="platform-form"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_avaliacao']) ?>"><input type="hidden" name="conversa_id" value="<?= (int)$pedido['id'] ?>">
<?php if ($erro): ?><p class="app-notice is-error" role="alert"><?= h($erro) ?></p><?php endif; ?><fieldset class="rating-field"><legend>Sua nota</legend><?php for($n=5;$n>=1;$n--): ?><input type="radio" id="nota<?= $n ?>" name="nota" value="<?= $n ?>"><label for="nota<?= $n ?>" title="<?= $n ?> estrelas">&#9733;</label><?php endfor; ?></fieldset>
<label for="comentario">Comentário</label><textarea id="comentario" name="comentario" rows="5" maxlength="1000" placeholder="Conte como foi trabalhar com este profissional."></textarea><button type="submit">Publicar avaliação</button></form></section></main>
<script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script></body></html>
