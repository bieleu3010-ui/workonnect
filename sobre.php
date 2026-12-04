<?php

declare(strict_types=1);
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sobre o Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="dashboard-body">
  <header class="site-header">
    <h1>Workonnect</h1>
    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu">
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <a href="index.php">Início</a>
      <a href="servicos.php">Serviços</a>
      <a href="sobre.php" aria-current="page">Sobre</a>
      <a href="<?= isset($_SESSION['usuario_id']) ? 'pedidos.php' : 'login.php' ?>"><?= isset($_SESSION['usuario_id']) ? 'Pedidos' : 'Entrar' ?></a>
    </nav>
  </header>
  <main class="dashboard-page about-page">
    <header class="dashboard-heading">
      <div>
        <span class="eyebrow">Trabalho de conclusão de curso</span>
        <h2>Sobre o Workonnect</h2>
        <p>Um marketplace de serviços digitais que conecta freelancers e clientes.</p>
      </div>
    </header>

    <section class="about-section">
      <h3>O problema</h3>
      <p>Quem contrata precisa comparar serviços, prazos e preços. Quem oferece o trabalho precisa divulgar suas habilidades e acompanhar os pedidos. O Workonnect reúne essas etapas no mesmo lugar.</p>
    </section>
    <section class="about-section">
      <h3>Como funciona</h3>
      <p>Freelancers publicam anúncios. Clientes pesquisam, conversam com os profissionais e acompanham a entrega. Depois de um pagamento simulado, o cliente pode publicar uma avaliação.</p>
    </section>
    <section class="about-section">
      <h3>Tecnologias</h3>
      <ul class="about-tech">
        <li>PHP</li>
        <li>MariaDB / MySQL</li>
        <li>HTML e CSS</li>
        <li>JavaScript</li>
      </ul>
    </section>
    <a class="primary-action about-link" href="servicos.php">Explorar serviços</a>
  </main>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
</body>
</html>
