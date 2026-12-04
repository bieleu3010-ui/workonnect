<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/notificacoes.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$conversaId = filter_input(INPUT_GET, 'conversa', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'conversa_id', FILTER_VALIDATE_INT);

if (!$conversaId) {
    header('Location: pedidos.php');
    exit;
}

$consultaPedido = $pdo->prepare(
    'SELECT c.id, c.cliente_id, c.freelancer_id, c.status_pedido, c.valor_acordado, c.pago_em,
            s.id AS servico_id, s.titulo AS servico_titulo,
            cliente.nome AS cliente_nome, freelancer.nome AS freelancer_nome,
            p.metodo, p.bandeira, p.ultimos_quatro, p.codigo_referencia
     FROM conversas c
     INNER JOIN servicos s ON s.id = c.servico_id
     INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
     INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
     LEFT JOIN pagamentos p ON p.conversa_id = c.id
     WHERE c.id = :id AND c.cliente_id = :cliente_id'
);
$consultaPedido->execute([
    ':id' => $conversaId,
    ':cliente_id' => $_SESSION['usuario_id'],
]);
$pedido = $consultaPedido->fetch();

if (!$pedido) {
    header('Location: pedidos.php');
    exit;
}

$consultaAvaliacao = $pdo->prepare('SELECT id FROM avaliacoes WHERE conversa_id = :id');
$consultaAvaliacao->execute([':id' => $conversaId]);
$avaliacaoExiste = (bool) $consultaAvaliacao->fetchColumn();

if ($pedido['status_pedido'] === 'em_conversa') {
    header('Location: chat.php?id=' . $conversaId);
    exit;
}

if (!isset($_SESSION['csrf_pagamento'])) {
    $_SESSION['csrf_pagamento'] = bin2hex(random_bytes(32));
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function validarLuhn(string $numero): bool
{
    $soma = 0;
    $dobrar = false;

    for ($indice = strlen($numero) - 1; $indice >= 0; $indice--) {
        $digito = (int) $numero[$indice];

        if ($dobrar) {
            $digito *= 2;
            if ($digito > 9) {
                $digito -= 9;
            }
        }

        $soma += $digito;
        $dobrar = !$dobrar;
    }

    return $soma > 0 && $soma % 10 === 0;
}

function detectarBandeira(string $numero): string
{
    if (preg_match('/^4/', $numero)) {
        return 'Visa';
    }

    if (preg_match('/^(5[1-5]|2[2-7])/', $numero)) {
        return 'Mastercard';
    }

    if (preg_match('/^3[47]/', $numero)) {
        return 'American Express';
    }

    if (preg_match('/^(4011|4312|4389|4514|4576|5041|5067|5090|6277|6362|6363)/', $numero)) {
        return 'Elo';
    }

    return 'Cartao';
}

function validadeFutura(string $validade): bool
{
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $validade, $partes)) {
        return false;
    }

    $mes = (int) $partes[1];
    $ano = 2000 + (int) $partes[2];
    $ultimoDia = (new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))
        ->modify('last day of this month 23:59:59');

    return $ultimoDia >= new DateTimeImmutable('now') && $ano <= (int) date('Y') + 20;
}

$mensagemErro = '';
$metodoSelecionado = (string) ($_POST['metodo'] ?? 'pix');
$nomeCartao = trim((string) ($_POST['nome_cartao'] ?? ''));
$numeroDigitado = (string) ($_POST['numero_cartao'] ?? '');
$validade = trim((string) ($_POST['validade'] ?? ''));
$cvvDigitado = (string) ($_POST['cvv'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pedido['status_pedido'] === 'aguardando_pagamento') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $metodosPermitidos = ['pix', 'credito', 'debito'];
    $numeroCartao = preg_replace('/\D/', '', $numeroDigitado);
    $cvv = preg_replace('/\D/', '', $cvvDigitado);
    $bandeira = null;
    $ultimosQuatro = null;

    if (!hash_equals($_SESSION['csrf_pagamento'], $token)) {
        $mensagemErro = 'Não foi possível validar o pagamento. Atualize a página.';
    } elseif (!in_array($metodoSelecionado, $metodosPermitidos, true)) {
        $mensagemErro = 'Escolha uma forma de pagamento válida.';
    } elseif ($metodoSelecionado !== 'pix') {
        if (mb_strlen($nomeCartao) < 3 || mb_strlen($nomeCartao) > 100) {
            $mensagemErro = 'Informe o nome impresso no cartão.';
        } elseif (strlen($numeroCartao) < 13 || strlen($numeroCartao) > 19
            || !validarLuhn($numeroCartao)) {
            $mensagemErro = 'O número do cartão não é válido.';
        } elseif (!validadeFutura($validade)) {
            $mensagemErro = 'Informe uma validade futura no formato MM/AA.';
        } elseif (!preg_match('/^\d{3,4}$/', $cvv)) {
            $mensagemErro = 'O código de segurança deve ter 3 ou 4 números.';
        } else {
            $bandeira = detectarBandeira($numeroCartao);
            $ultimosQuatro = substr($numeroCartao, -4);
        }
    }

    if ($mensagemErro === '') {
        try {
            $pdo->beginTransaction();

            $aprovaPedido = $pdo->prepare(
                'UPDATE conversas
                 SET status_pedido = "pago",
                     pago_em = CURRENT_TIMESTAMP,
                     atualizada_em = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND cliente_id = :cliente_id
                   AND status_pedido = "aguardando_pagamento"'
            );
            $aprovaPedido->execute([
                ':id' => $conversaId,
                ':cliente_id' => $_SESSION['usuario_id'],
            ]);

            if ($aprovaPedido->rowCount() !== 1) {
                throw new RuntimeException('Pedido ja processado.');
            }

            $referencia = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
            $salvaPagamento = $pdo->prepare(
                'INSERT INTO pagamentos
                    (conversa_id, cliente_id, valor, metodo, bandeira, ultimos_quatro, codigo_referencia)
                 VALUES
                    (:conversa_id, :cliente_id, :valor, :metodo, :bandeira, :ultimos_quatro, :referencia)'
            );
            $salvaPagamento->execute([
                ':conversa_id' => $conversaId,
                ':cliente_id' => $_SESSION['usuario_id'],
                ':valor' => $pedido['valor_acordado'],
                ':metodo' => $metodoSelecionado,
                ':bandeira' => $bandeira,
                ':ultimos_quatro' => $ultimosQuatro,
                ':referencia' => $referencia,
            ]);

            $registraMensagem = $pdo->prepare(
                'INSERT INTO mensagens (conversa_id, remetente_id, mensagem)
                 VALUES (:conversa_id, :remetente_id, :mensagem)'
            );
            $registraMensagem->execute([
                ':conversa_id' => $conversaId,
                ':remetente_id' => $_SESSION['usuario_id'],
                ':mensagem' => 'Pagamento simulado aprovado. O pedido foi concluido com sucesso.',
            ]);
            criarNotificacao($pdo, (int) $pedido['freelancer_id'], 'pagamento',
                'Pagamento aprovado', $pedido['cliente_nome'] . ' concluiu o pagamento simulado.',
                'chat.php?id=' . $conversaId);

            $pdo->commit();
            $_SESSION['csrf_pagamento'] = bin2hex(random_bytes(32));
            header('Location: pagamento.php?conversa=' . $conversaId . '&sucesso=1');
            exit;
        } catch (Throwable $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $mensagemErro = 'Não foi possível concluir o pagamento simulado.';
        }
    }
}

$codigoPix = 'WORKONNECT-PIX-SIMULADO-' . $conversaId . '-' .
    strtoupper(substr(hash('sha256', $_SESSION['csrf_pagamento']), 0, 16));

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pagamento simulado - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>
<body class="payment-body">
  <header class="site-header">
    <h1>Workonnect</h1>
    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <span class="nav-user">Olá, <?= escapar($pedido['cliente_nome']) ?></span>
      <a href="index.php">Início</a>
      <a href="servicos.php">Serviços</a>
      <a href="pedidos.php">Pedidos</a>
      <a href="logout.php">Sair</a>
    </nav>
  </header>

  <main class="payment-page">
    <?php if ($pedido['status_pedido'] === 'pago'): ?>
      <section class="payment-success">
        <span class="payment-success-mark">&#10003;</span>
        <span class="eyebrow">Pagamento aprovado</span>
        <h2>Pedido concluído com sucesso</h2>
        <p>Esta foi uma simulação. Nenhum valor real foi cobrado.</p>

        <div class="payment-receipt">
          <div><span>Serviço</span><strong><?= escapar($pedido['servico_titulo']) ?></strong></div>
          <div><span>Freelancer</span><strong><?= escapar($pedido['freelancer_nome']) ?></strong></div>
          <div><span>Valor</span><strong>R$ <?= number_format((float) $pedido['valor_acordado'], 2, ',', '.') ?></strong></div>
          <div><span>Método</span><strong><?= escapar(ucfirst($pedido['metodo'] ?? '')) ?><?= $pedido['ultimos_quatro'] ? ' final ' . escapar($pedido['ultimos_quatro']) : '' ?></strong></div>
          <div><span>Referência</span><strong><?= escapar($pedido['codigo_referencia'] ?? '') ?></strong></div>
        </div>

        <?php if (!$avaliacaoExiste): ?><a class="primary-action" href="avaliar.php?conversa=<?= (int) $pedido['id'] ?>">Avaliar este serviço</a><?php endif; ?>
        <a href="chat.php?id=<?= (int) $pedido['id'] ?>">Voltar para a conversa</a>
      </section>
    <?php else: ?>
      <div class="payment-layout">
        <section class="payment-form-panel">
          <span class="eyebrow">Ambiente de simulação</span>
          <h2>Finalizar pagamento</h2>
          <p class="payment-warning">Não use dados reais. Nenhuma cobrança será realizada.</p>

          <form id="paymentForm" method="POST" action="pagamento.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= escapar($_SESSION['csrf_pagamento']) ?>" />
            <input type="hidden" name="conversa_id" value="<?= (int) $pedido['id'] ?>" />

            <p class="form-feedback<?= $mensagemErro !== '' ? ' visible error' : '' ?>" id="paymentServerError" role="alert"><?= escapar($mensagemErro) ?></p>

            <fieldset class="payment-methods">
              <legend>Forma de pagamento</legend>
              <label>
                <input type="radio" name="metodo" value="pix" <?= $metodoSelecionado === 'pix' ? 'checked' : '' ?> />
                <span>Pix</span>
              </label>
              <label>
                <input type="radio" name="metodo" value="credito" <?= $metodoSelecionado === 'credito' ? 'checked' : '' ?> />
                <span>Crédito</span>
              </label>
              <label>
                <input type="radio" name="metodo" value="debito" <?= $metodoSelecionado === 'debito' ? 'checked' : '' ?> />
                <span>Débito</span>
              </label>
            </fieldset>

            <section class="payment-method-panel" data-payment-panel="pix">
              <div class="fake-pix-code" aria-label="Código Pix simulado">
                <b>PIX</b>
                <span>SIMULADO</span>
              </div>
              <label for="pixCode">Código copia e cola</label>
              <div class="pix-copy-row">
                <input type="text" id="pixCode" value="<?= escapar($codigoPix) ?>" readonly />
                <button type="button" id="copyPixCode">Copiar</button>
              </div>
              <p>Use o botao abaixo para simular a confirmacao do Pix.</p>
            </section>

            <section class="payment-method-panel" data-payment-panel="card" hidden>
              <div class="payment-field">
                <label for="cardName">Nome impresso no cartão</label>
                <input type="text" id="cardName" name="nome_cartao" value="<?= escapar($nomeCartao) ?>" maxlength="100" autocomplete="cc-name" placeholder="NOME DE TESTE" />
                <span class="payment-field-error" data-error-for="cardName"></span>
              </div>

              <div class="payment-field">
                <label for="cardNumber">Número do cartão</label>
                <input type="text" id="cardNumber" name="numero_cartao" value="<?= escapar($numeroDigitado) ?>" inputmode="numeric" maxlength="23" autocomplete="cc-number" placeholder="0000 0000 0000 0000" />
                <span class="payment-field-error" data-error-for="cardNumber"></span>
              </div>

              <div class="payment-card-grid">
                <div class="payment-field">
                  <label for="cardExpiry">Validade</label>
                  <input type="text" id="cardExpiry" name="validade" value="<?= escapar($validade) ?>" inputmode="numeric" maxlength="5" autocomplete="cc-exp" placeholder="MM/AA" />
                  <span class="payment-field-error" data-error-for="cardExpiry"></span>
                </div>

                <div class="payment-field">
                  <label for="cardCvv">CVV</label>
                  <input type="password" id="cardCvv" name="cvv" inputmode="numeric" maxlength="4" autocomplete="cc-csc" placeholder="123" />
                  <span class="payment-field-error" data-error-for="cardCvv"></span>
                </div>
              </div>
            </section>

            <button class="payment-submit" type="submit">Confirmar pagamento simulado</button>
          </form>
        </section>

        <aside class="payment-summary">
          <span>Resumo do pedido</span>
          <h3><?= escapar($pedido['servico_titulo']) ?></h3>
          <p>Profissional: <strong><?= escapar($pedido['freelancer_nome']) ?></strong></p>
          <div>
            <span>Total</span>
            <strong>R$ <?= number_format((float) $pedido['valor_acordado'], 2, ',', '.') ?></strong>
          </div>
          <a href="chat.php?id=<?= (int) $pedido['id'] ?>">Voltar para a conversa</a>
        </aside>
      </div>
    <?php endif; ?>
  </main>

  <?php if ($pedido['status_pedido'] !== 'pago'): ?>
    <script src="assets/js/pagamento.js?v=<?= filemtime(__DIR__ . '/assets/js/pagamento.js') ?>"></script>
  <?php endif; ?>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
</body>
</html>
