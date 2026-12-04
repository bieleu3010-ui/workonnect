<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/autenticacao.php';
require_once __DIR__ . '/includes/notificacoes.php';
require_once __DIR__ . '/includes/cabecalho.php';

$usuario = usuarioAutenticado($pdo);
exigirFreelancer($usuario);
$_SESSION['csrf_gerenciar_servico'] ??= bin2hex(random_bytes(32));
$resultado = $_SESSION['resultado_servico'] ?? null;
unset($_SESSION['resultado_servico']);

$consulta = $pdo->prepare(
    'SELECT s.id, s.titulo, s.categoria, s.preco, s.status, COUNT(DISTINCT c.id) AS pedidos
     FROM servicos s
     LEFT JOIN conversas c ON c.servico_id = s.id
     WHERE s.usuario_id = :id AND s.status <> "excluido"
     GROUP BY s.id ORDER BY s.criado_em DESC'
);
$consulta->execute([':id' => $usuario['id']]);
$servicos = $consulta->fetchAll();
$naoLidas = contarNotificacoesNaoLidas($pdo, (int) $usuario['id']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Meus serviços - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="dashboard-body">
  <?php renderizarCabecalho($usuario, 'meus-servicos', $naoLidas); ?>
  <main class="dashboard-page">
    <header class="dashboard-heading">
      <div>
        <span class="eyebrow">Gestão de anúncios</span>
        <h2>Meus serviços</h2>
      </div>
      <a class="primary-action" href="publicar-servico.php">Novo serviço</a>
    </header>

    <?php if ($resultado): ?>
      <?php $falhou = $resultado[0] === 'erro'; ?>
      <p class="app-notice <?= $falhou ? 'is-error' : 'is-success' ?>"
        role="<?= $falhou ? 'alert' : 'status' ?>"><?= h($resultado[1]) ?></p>
    <?php endif; ?>

    <?php if ($servicos): ?>
      <div class="management-list">
        <?php foreach ($servicos as $servico): ?>
          <?php $ativo = $servico['status'] === 'ativo'; ?>
          <article class="management-row">
            <div>
              <span><?= h($servico['categoria']) ?> · <?= (int) $servico['pedidos'] ?> <?= (int) $servico['pedidos'] === 1 ? 'pedido' : 'pedidos' ?></span>
              <h3><?= h($servico['titulo']) ?></h3>
              <p>R$ <?= number_format((float) $servico['preco'], 2, ',', '.') ?>
                · <b class="status-text"><?= $ativo ? 'Ativo' : 'Pausado' ?></b></p>
            </div>
            <div class="management-actions">
              <a href="editar-servico.php?id=<?= (int) $servico['id'] ?>">Editar</a>
              <form class="management-actions" method="post" action="gerenciar-servico.php">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_gerenciar_servico']) ?>">
                <input type="hidden" name="servico_id" value="<?= (int) $servico['id'] ?>">
                <button type="submit" name="acao" value="<?= $ativo ? 'pausar' : 'ativar' ?>"><?= $ativo ? 'Pausar' : 'Reativar' ?></button>
                <button type="submit" class="danger-button" name="acao" value="excluir"
                  data-confirm-action="Excluir anúncio"
                  data-confirm-message="O anúncio sairá do catálogo e de Meus serviços. Os pedidos existentes continuarão no histórico.">Excluir</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="dashboard-empty">Você ainda não tem serviços publicados.</p>
    <?php endif; ?>
  </main>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
  <script src="assets/js/confirmacao.js?v=<?= filemtime(__DIR__ . '/assets/js/confirmacao.js') ?>"></script>
</body>
</html>
