<?php

declare(strict_types=1);

session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: servicos.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Workonnect - Serviços Digitais</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>

<body>
  <header class="site-header">
    <h1>Workonnect</h1>

    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
      <span></span><span></span><span></span>
    </button>

    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <a href="index.php" aria-current="page">Início</a>
      <a href="servicos.php">Serviços</a>
      <a href="login.php">Entrar</a>
      <a href="sobre.php">Sobre</a>
    </nav>
  </header>

  <main>
    <section class="hero">
      <div class="hero-content">
        <span class="eyebrow">Marketplace de freelancers digitais</span>
        <h2>Conecte talentos digitais a quem precisa de soluções</h2>
        <p>
          Na Workonnect, profissionais divulgam seus serviços e clientes
          encontram especialistas para design, programação, marketing,
          edição de vídeo, escrita e muito mais.
        </p>

        <div class="hero-actions">
          <a class="button primary-button" href="servicos.php">Explorar serviços</a>
          <a class="button secondary-button" href="login.php?painel=register&tipo=freelancer">Publicar serviço</a>
        </div>
      </div>
    </section>

    <section class="section">
      <h2>Como funciona</h2>

      <div class="cards">
        <article class="card">
          <span class="card-number">01</span>
          <h3>Publique</h3>
          <p>
            Freelancers criam anúncios com seus serviços, preços, prazos e
            detalhes do que oferecem.
          </p>
        </article>

        <article class="card">
          <span class="card-number">02</span>
          <h3>Encontre</h3>
          <p>
            Clientes pesquisam por categoria, comparam opções e escolhem o
            profissional ideal.
          </p>
        </article>

        <article class="card">
          <span class="card-number">03</span>
          <h3>Contrate</h3>
          <p>
            As duas partes conversam, combinam os detalhes e tiram o projeto
            do papel.
          </p>
        </article>
      </div>
    </section>

    <section class="section services-section" id="servicos">
      <h2>Serviços populares</h2>

      <div class="cards">
        <article class="card">
          <span class="service-icon">DG</span>
          <h3>Design Gráfico</h3>
          <p>Logotipos, artes para redes sociais, banners e identidade visual.</p>
        </article>

        <article class="card">
          <span class="service-icon">WEB</span>
          <h3>Criação de Sites</h3>
          <p>Landing pages, lojas virtuais, blogs e sistemas personalizados.</p>
        </article>

        <article class="card">
          <span class="service-icon">MKT</span>
          <h3>Marketing Digital</h3>
          <p>Gestão de redes sociais, anúncios pagos, copywriting e SEO.</p>
        </article>
      </div>
    </section>

    <section class="cta">
      <h2>Comece agora na Workonnect</h2>
      <p>Publique um serviço ou encontre um freelancer para transformar sua ideia em realidade.</p>
      <a class="button cta-button" href="login.php?painel=register">Criar conta grátis</a>
    </section>
  </main>

  <footer class="site-footer">
    <p><a href="sobre.php">Sobre o Workonnect</a></p>
    <p>&copy; 2026 Workonnect. Todos os direitos reservados.</p>
  </footer>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
</body>
</html>
