<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/autenticacao.php';
require_once __DIR__ . '/includes/notificacoes.php';
require_once __DIR__ . '/includes/cabecalho.php';

$usuario = usuarioAutenticado($pdo);
$naoLidas = contarNotificacoesNaoLidas($pdo, (int) $usuario['id']);

$consultaConversas = $pdo->prepare(
    'SELECT c.id, c.servico_id, c.status_pedido, c.valor_acordado,
            s.titulo AS servico_titulo,
            CASE WHEN c.cliente_id = :usuario_nome_id
                 THEN freelancer.nome ELSE cliente.nome END AS contato_nome,
            CASE WHEN c.cliente_id = :usuario_foto_id
                 THEN perfil_freelancer.foto ELSE perfil_cliente.foto END AS contato_foto,
            ultima.mensagem AS ultima_mensagem,
            ultima.enviada_em AS ultima_mensagem_em,
            (SELECT COUNT(*)
             FROM mensagens nao_lida
             WHERE nao_lida.conversa_id = c.id
               AND nao_lida.remetente_id <> :usuario_nao_lida_id
               AND nao_lida.lida_em IS NULL) AS nao_lidas
     FROM conversas c
     INNER JOIN servicos s ON s.id = c.servico_id
     INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
     INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
     LEFT JOIN perfis_freelancer perfil_cliente ON perfil_cliente.usuario_id = cliente.id
     LEFT JOIN perfis_freelancer perfil_freelancer ON perfil_freelancer.usuario_id = freelancer.id
     LEFT JOIN mensagens ultima ON ultima.id = (
         SELECT MAX(mensagem_recente.id)
         FROM mensagens mensagem_recente
         WHERE mensagem_recente.conversa_id = c.id
     )
     WHERE c.cliente_id = :usuario_cliente_id OR c.freelancer_id = :usuario_freelancer_id
     ORDER BY COALESCE(ultima.enviada_em, c.atualizada_em) DESC, c.id DESC'
);
$consultaConversas->execute([
    ':usuario_nome_id' => $usuario['id'],
    ':usuario_foto_id' => $usuario['id'],
    ':usuario_nao_lida_id' => $usuario['id'],
    ':usuario_cliente_id' => $usuario['id'],
    ':usuario_freelancer_id' => $usuario['id'],
]);
$conversas = $consultaConversas->fetchAll();

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function inicialNome(string $nome): string
{
    return mb_strtoupper(mb_substr(trim($nome), 0, 1, 'UTF-8'), 'UTF-8');
}

function resumoMensagem(?string $mensagem): string
{
    if (!$mensagem) {
        return 'Conversa iniciada. Envie a primeira mensagem.';
    }

    $mensagem = preg_replace('/\s+/', ' ', trim($mensagem));
    return mb_strlen($mensagem) > 72
        ? mb_substr($mensagem, 0, 69, 'UTF-8') . '...'
        : $mensagem;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pedidos e conversas - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>
<body class="orders-body">
  <?php renderizarCabecalho($usuario, 'pedidos', $naoLidas); ?>

  <main class="orders-page">
    <section class="orders-panel">
      <header class="orders-heading">
        <div>
          <span class="eyebrow">Mensagens</span>
          <h2>Pedidos e conversas</h2>
          <p><?= $usuario['tipo_conta'] === 'cliente' ? 'Converse com os profissionais dos serviços que você encontrou.' : 'Acompanhe clientes interessados nos seus serviços.' ?></p>
        </div>
        <a href="servicos.php">Explorar serviços</a>
      </header>

      <?php if ($conversas): ?>
        <div class="contact-list">
          <?php foreach ($conversas as $conversa): ?>
            <?php
              $fotoExiste = !empty($conversa['contato_foto']) && is_file(__DIR__ . '/' . $conversa['contato_foto']);
              $horario = $conversa['ultima_mensagem_em']
                  ? date('d/m H:i', strtotime($conversa['ultima_mensagem_em']))
                  : '';
            ?>
            <a class="contact-row" href="chat.php?id=<?= (int) $conversa['id'] ?>">
              <div class="contact-avatar">
                <?php if ($fotoExiste): ?>
                  <img src="<?= escapar($conversa['contato_foto']) ?>" alt="Foto de <?= escapar($conversa['contato_nome']) ?>" />
                <?php else: ?>
                  <span><?= escapar(inicialNome($conversa['contato_nome'])) ?></span>
                <?php endif; ?>
              </div>

              <div class="contact-content">
                <div class="contact-topline">
                  <strong><?= escapar($conversa['contato_nome']) ?></strong>
                  <time><?= escapar($horario) ?></time>
                </div>
                <div class="contact-service-line">
                  <span class="contact-service"><?= escapar($conversa['servico_titulo']) ?></span>
                  <span class="order-state state-<?= escapar($conversa['status_pedido']) ?>">
                    <?php if ($conversa['status_pedido'] === 'aguardando_pagamento'): ?>
                      Aguardando pagamento
                    <?php elseif ($conversa['status_pedido'] === 'pago'): ?>
                      Pago
                    <?php else: ?>
                      Em andamento
                    <?php endif; ?>
                  </span>
                </div>
                <div class="contact-preview">
                  <p><?= escapar(resumoMensagem($conversa['ultima_mensagem'])) ?></p>
                  <?php if ((int) $conversa['nao_lidas'] > 0): ?>
                    <span class="unread-badge"><?= (int) $conversa['nao_lidas'] ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="orders-empty">
          <span>Workonnect</span>
          <h3>Nenhuma conversa iniciada</h3>
          <p><?= $usuario['tipo_conta'] === 'cliente' ? 'Abra um servico e converse com o freelancer para iniciar um pedido.' : 'As conversas de clientes interessados aparecerao aqui.' ?></p>
          <a href="servicos.php">Encontrar serviços</a>
        </div>
      <?php endif; ?>
    </section>
  </main>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
</body>
</html>
