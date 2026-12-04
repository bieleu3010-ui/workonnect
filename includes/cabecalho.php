<?php

declare(strict_types=1);

function renderizarCabecalho(array $usuario, string $paginaAtual, int $naoLidas = 0): void
{
    $esc = static fn(string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
    $painel = $usuario['tipo_conta'] === 'freelancer'
        ? 'painel-freelancer.php'
        : 'painel-cliente.php';
    ?>
    <header class="site-header">
      <h1>Workonnect</h1>
      <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
        <span></span><span></span><span></span>
      </button>
      <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
        <span class="nav-user">Olá, <?= $esc($usuario['nome']) ?></span>
        <a href="index.php">Início</a>
        <a href="servicos.php" <?= $paginaAtual === 'servicos' ? 'aria-current="page"' : '' ?>>Serviços</a>
        <a href="<?= $painel ?>" <?= $paginaAtual === 'painel' ? 'aria-current="page"' : '' ?>>Painel</a>
        <?php if ($usuario['tipo_conta'] === 'freelancer'): ?>
          <a href="publicar-servico.php">Publicar serviço</a>
          <a href="meus-servicos.php" <?= $paginaAtual === 'meus-servicos' ? 'aria-current="page"' : '' ?>>Meus serviços</a>
          <a href="perfil.php">Perfil</a>
        <?php else: ?>
          <a href="favoritos.php" <?= $paginaAtual === 'favoritos' ? 'aria-current="page"' : '' ?>>Favoritos</a>
        <?php endif; ?>
        <a href="pedidos.php" <?= $paginaAtual === 'pedidos' ? 'aria-current="page"' : '' ?>>Pedidos</a>
        <a href="notificacoes.php" <?= $paginaAtual === 'notificacoes' ? 'aria-current="page"' : '' ?>>
          Notificações<?= $naoLidas > 0 ? ' (' . $naoLidas . ')' : '' ?>
        </a>
        <?php if ((int) $usuario['administrador'] === 1): ?>
          <a href="admin.php" <?= $paginaAtual === 'admin' ? 'aria-current="page"' : '' ?>>Administração</a>
        <?php endif; ?>
        <a href="sobre.php" <?= $paginaAtual === 'sobre' ? 'aria-current="page"' : '' ?>>Sobre</a>
        <a href="logout.php">Sair</a>
      </nav>
    </header>
    <?php
}
