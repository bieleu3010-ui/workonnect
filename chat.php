<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$conversaId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$conversaId) {
    header('Location: pedidos.php');
    exit;
}

$consultaConversa = $pdo->prepare(
    'SELECT c.id, c.cliente_id, c.freelancer_id, c.status_pedido,
            c.valor_acordado, c.finalizado_em, c.pago_em, s.id AS servico_id,
            s.titulo AS servico_titulo,
            atual.nome AS usuario_nome, atual.tipo_conta AS usuario_tipo,
            CASE WHEN c.cliente_id = :usuario_contato_id
                 THEN freelancer.nome ELSE cliente.nome END AS contato_nome,
            CASE WHEN c.cliente_id = :usuario_foto_id
                 THEN perfil_freelancer.foto ELSE perfil_cliente.foto END AS contato_foto
     FROM conversas c
     INNER JOIN servicos s ON s.id = c.servico_id
     INNER JOIN usuarios atual ON atual.id = :usuario_atual_id
     INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
     INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
     LEFT JOIN perfis_freelancer perfil_cliente ON perfil_cliente.usuario_id = cliente.id
     LEFT JOIN perfis_freelancer perfil_freelancer ON perfil_freelancer.usuario_id = freelancer.id
     WHERE c.id = :conversa_id
       AND (c.cliente_id = :usuario_cliente_id OR c.freelancer_id = :usuario_freelancer_id)'
);
$consultaConversa->execute([
    ':usuario_contato_id' => $_SESSION['usuario_id'],
    ':usuario_foto_id' => $_SESSION['usuario_id'],
    ':usuario_atual_id' => $_SESSION['usuario_id'],
    ':conversa_id' => $conversaId,
    ':usuario_cliente_id' => $_SESSION['usuario_id'],
    ':usuario_freelancer_id' => $_SESSION['usuario_id'],
]);
$conversa = $consultaConversa->fetch();

if (!$conversa) {
    header('Location: pedidos.php');
    exit;
}

$_SESSION['usuario_nome'] = $conversa['usuario_nome'];
$_SESSION['usuario_tipo'] = $conversa['usuario_tipo'];

if (!isset($_SESSION['csrf_chat'])) {
    $_SESSION['csrf_chat'] = bin2hex(random_bytes(32));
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

$consultaMensagens = $pdo->prepare(
    'SELECT recentes.id, recentes.remetente_id, recentes.mensagem, recentes.enviada_em
     FROM (
         SELECT id, remetente_id, mensagem, enviada_em
         FROM mensagens
         WHERE conversa_id = :conversa_id
         ORDER BY id DESC
         LIMIT 100
     ) recentes
     ORDER BY recentes.id ASC'
);
$consultaMensagens->execute([':conversa_id' => $conversaId]);
$mensagens = $consultaMensagens->fetchAll();
$ultimaMensagemId = $mensagens ? (int) end($mensagens)['id'] : 0;

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

$fotoExiste = !empty($conversa['contato_foto']) && is_file(__DIR__ . '/' . $conversa['contato_foto']);
$inicial = mb_strtoupper(mb_substr(trim($conversa['contato_nome']), 0, 1, 'UTF-8'), 'UTF-8');
$erroFinalizacao = $_SESSION['erro_finalizacao'][(int) $conversa['id']] ?? '';
unset($_SESSION['erro_finalizacao'][(int) $conversa['id']]);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Conversa com <?= escapar($conversa['contato_nome']) ?> - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>
<body class="chat-body">
  <header class="site-header chat-site-header">
    <h1>Workonnect</h1>
    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <span class="nav-user">Olá, <?= escapar($conversa['usuario_nome']) ?></span>
      <a href="index.php">Início</a>
      <a href="servicos.php">Serviços</a>
      <?php if ($conversa['usuario_tipo'] === 'freelancer'): ?>
        <a href="publicar-servico.php">Publicar serviço</a>
        <a href="perfil.php">Perfil</a>
      <?php endif; ?>
      <a href="pedidos.php">Pedidos</a>
      <a href="logout.php">Sair</a>
    </nav>
  </header>

  <main
    class="chat-page"
    id="chatRoot"
    data-conversation-id="<?= (int) $conversa['id'] ?>"
    data-last-message-id="<?= $ultimaMensagemId ?>"
    data-csrf-token="<?= escapar($_SESSION['csrf_chat']) ?>"
  >
    <section class="chat-window">
      <header class="chat-heading">
        <a class="chat-back" href="pedidos.php" aria-label="Voltar para pedidos">&#8592;</a>
        <div class="contact-avatar chat-avatar">
          <?php if ($fotoExiste): ?>
            <img src="<?= escapar($conversa['contato_foto']) ?>" alt="Foto de <?= escapar($conversa['contato_nome']) ?>" />
          <?php else: ?>
            <span><?= escapar($inicial) ?></span>
          <?php endif; ?>
        </div>
        <div class="chat-contact-name">
          <strong><?= escapar($conversa['contato_nome']) ?></strong>
          <a href="servico.php?id=<?= (int) $conversa['servico_id'] ?>"><?= escapar($conversa['servico_titulo']) ?></a>
        </div>
      </header>

      <div class="chat-order-status status-<?= escapar($conversa['status_pedido']) ?>">
        <?php if ($conversa['status_pedido'] === 'em_conversa'): ?>
          <div>
            <strong>Serviço em andamento</strong>
            <span>Cliente e freelancer podem combinar os detalhes pelo chat.</span>
          </div>
          <?php if ($conversa['usuario_tipo'] === 'freelancer'): ?>
            <form method="POST" action="finalizar-servico.php">
              <input type="hidden" name="csrf_token" value="<?= escapar($_SESSION['csrf_chat']) ?>" />
              <input type="hidden" name="conversa_id" value="<?= (int) $conversa['id'] ?>" />
              <button type="submit" data-confirm-action="Finalizar serviço"
                data-confirm-message="O cliente poderá fazer o pagamento simulado pelo valor anunciado.">Finalizar serviço</button>
            </form>
          <?php endif; ?>
        <?php elseif ($conversa['status_pedido'] === 'aguardando_pagamento'): ?>
          <div>
            <strong>Aguardando pagamento</strong>
            <span>Valor: R$ <?= number_format((float) $conversa['valor_acordado'], 2, ',', '.') ?></span>
          </div>
          <?php if ($conversa['usuario_tipo'] === 'cliente'): ?>
            <a href="pagamento.php?conversa=<?= (int) $conversa['id'] ?>">Realizar pagamento</a>
          <?php else: ?>
            <span class="status-waiting">Aguardando o cliente</span>
          <?php endif; ?>
        <?php else: ?>
          <div>
            <strong>Pagamento aprovado</strong>
            <span>Pedido concluido no valor de R$ <?= number_format((float) $conversa['valor_acordado'], 2, ',', '.') ?>.</span>
          </div>
          <?php if ($conversa['usuario_tipo'] === 'cliente'): ?>
            <a href="pagamento.php?conversa=<?= (int) $conversa['id'] ?>">Ver comprovante</a>
          <?php else: ?>
            <span class="status-paid">Concluido</span>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="chat-messages" id="chatMessages" aria-live="polite">
        <?php if (!$mensagens): ?>
          <div class="chat-start" id="chatStart">
            <span>Inicio da conversa</span>
            <p>Envie uma mensagem sobre o servico para combinar os detalhes.</p>
          </div>
        <?php endif; ?>

        <?php foreach ($mensagens as $mensagem): ?>
          <?php $propria = (int) $mensagem['remetente_id'] === (int) $_SESSION['usuario_id']; ?>
          <div class="message-row<?= $propria ? ' own' : '' ?>" data-message-id="<?= (int) $mensagem['id'] ?>">
            <div class="message-bubble">
              <p><?= escapar($mensagem['mensagem']) ?></p>
              <time><?= date('H:i', strtotime($mensagem['enviada_em'])) ?></time>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($erroFinalizacao !== ''): ?>
        <p class="app-notice is-error chat-notice" role="alert"><?= escapar($erroFinalizacao) ?></p>
      <?php endif; ?>

      <form class="chat-form" id="chatForm">
        <label class="sr-only" for="chatMessage">Mensagem</label>
        <textarea id="chatMessage" name="mensagem" rows="1" maxlength="1000" placeholder="Digite uma mensagem" required></textarea>
        <button type="submit">Enviar</button>
      </form>
      <p class="chat-error" id="chatError" role="alert" aria-live="polite"></p>
    </section>
  </main>

  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
  <script src="assets/js/chat.js?v=<?= filemtime(__DIR__ . '/assets/js/chat.js') ?>"></script>
  <script src="assets/js/confirmacao.js?v=<?= filemtime(__DIR__ . '/assets/js/confirmacao.js') ?>"></script>
</body>
</html>
