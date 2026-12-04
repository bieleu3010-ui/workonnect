<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

$servicoId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$servicoId) {
    header('Location: servicos.php');
    exit;
}

$consultaServico = $pdo->prepare(
    'SELECT s.id, s.titulo, s.descricao, s.categoria, s.preco, s.prazo_dias,
            s.habilidades, s.imagem, s.criado_em,
            u.nome AS freelancer_nome, u.id AS freelancer_id,
            p.cidade, p.descricao AS freelancer_descricao, p.formacao,
            p.habilidades AS freelancer_habilidades, p.foto AS freelancer_foto
     FROM servicos s
     INNER JOIN usuarios u ON u.id = s.usuario_id
     LEFT JOIN perfis_freelancer p ON p.usuario_id = u.id
     WHERE s.id = :id AND s.status = "ativo"'
);
$consultaServico->execute([':id' => $servicoId]);
$servico = $consultaServico->fetch();

if (!$servico) {
    http_response_code(404);
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function listaHabilidades(?string $habilidades): array
{
    if (!$habilidades) {
        return [];
    }

    return array_values(array_filter(array_map('trim', explode(',', $habilidades))));
}

function classeCapa(string $categoria): string
{
    $classes = [
        'Design' => 'cover-design',
        'Programacao e Tecnologia' => 'cover-technology',
        'Marketing Digital' => 'cover-marketing',
        'Video e Animacao' => 'cover-video',
        'Escrita e Traducao' => 'cover-writing',
        'Musica e Audio' => 'cover-audio',
        'Negocios' => 'cover-business',
    ];

    return $classes[$categoria] ?? 'cover-default';
}

$usuarioNome = $_SESSION['usuario_nome'] ?? null;
$usuarioTipo = $_SESSION['usuario_tipo'] ?? null;

if ($usuarioNome !== null && !isset($_SESSION['csrf_conversa'])) {
    $_SESSION['csrf_conversa'] = bin2hex(random_bytes(32));
}

if ($usuarioTipo === 'cliente' && !isset($_SESSION['csrf_favorito'])) {
    $_SESSION['csrf_favorito'] = bin2hex(random_bytes(32));
}

if ($servico) {
    $imagemExiste = !empty($servico['imagem']) && is_file(__DIR__ . '/' . $servico['imagem']);
    $fotoExiste = !empty($servico['freelancer_foto']) && is_file(__DIR__ . '/' . $servico['freelancer_foto']);
    $inicial = mb_strtoupper(mb_substr(trim($servico['freelancer_nome']), 0, 1, 'UTF-8'), 'UTF-8');
    $habilidadesServico = listaHabilidades($servico['habilidades']);
    $habilidadesFreelancer = listaHabilidades($servico['freelancer_habilidades']);
    $consultaAvaliacoes = $pdo->prepare(
        'SELECT a.nota, a.comentario, a.criado_em, u.nome AS cliente_nome
         FROM avaliacoes a INNER JOIN usuarios u ON u.id = a.cliente_id
         WHERE a.servico_id = :servico_id ORDER BY a.criado_em DESC LIMIT 20'
    );
    $consultaAvaliacoes->execute([':servico_id' => $servicoId]);
    $avaliacoes = $consultaAvaliacoes->fetchAll();
    $notaMedia = $avaliacoes ? array_sum(array_column($avaliacoes, 'nota')) / count($avaliacoes) : 0;
    $favoritado = false;
    if ($usuarioTipo === 'cliente') {
        $consultaFavorito = $pdo->prepare('SELECT 1 FROM favoritos WHERE usuario_id = :usuario_id AND servico_id = :servico_id');
        $consultaFavorito->execute([':usuario_id' => $_SESSION['usuario_id'], ':servico_id' => $servicoId]);
        $favoritado = (bool) $consultaFavorito->fetchColumn();
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $servico ? escapar($servico['titulo']) . ' - Workonnect' : 'Serviço não encontrado - Workonnect' ?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>
<body class="service-detail-body">
  <header class="site-header">
    <h1>Workonnect</h1>
    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <?php if ($usuarioNome !== null): ?>
        <span class="nav-user">Olá, <?= escapar($usuarioNome) ?></span>
      <?php endif; ?>
      <a href="index.php">Início</a>
      <a href="servicos.php">Serviços</a>
      <?php if ($usuarioNome !== null): ?>
        <a href="<?= $usuarioTipo === 'freelancer' ? 'painel-freelancer.php' : 'painel-cliente.php' ?>">Painel</a>
        <?php if ($usuarioTipo === 'freelancer'): ?>
          <a href="publicar-servico.php">Publicar serviço</a>
          <a href="meus-servicos.php">Meus serviços</a>
          <a href="perfil.php">Perfil</a>
        <?php else: ?>
          <a href="favoritos.php">Favoritos</a>
        <?php endif; ?>
        <a href="pedidos.php">Pedidos</a>
        <a href="notificacoes.php">Notificacoes</a>
        <?php if (!empty($_SESSION['usuario_admin'])): ?><a href="admin.php">Administracao</a><?php endif; ?>
        <a href="logout.php">Sair</a>
      <?php else: ?>
        <a href="login.php">Entrar</a>
      <?php endif; ?>
    </nav>
  </header>

  <?php if (!$servico): ?>
    <main class="not-found-page">
      <span>404</span>
      <h2>Serviço não encontrado</h2>
      <p>Este anuncio nao existe ou nao esta mais disponivel.</p>
      <a href="servicos.php">Explorar outros servicos</a>
    </main>
  <?php else: ?>
    <main class="service-detail-page">
      <div class="service-breadcrumb">
        <a href="servicos.php">Serviços</a>
        <span>/</span>
        <a href="servicos.php?busca=<?= urlencode($servico['categoria']) ?>"><?= escapar($servico['categoria']) ?></a>
      </div>

      <div class="service-detail-layout">
        <article class="service-main-content">
          <span class="service-category"><?= escapar($servico['categoria']) ?></span>
          <h2><?= escapar($servico['titulo']) ?></h2>

          <div class="service-detail-author">
            <div class="detail-avatar">
              <?php if ($fotoExiste): ?>
                <img src="<?= escapar($servico['freelancer_foto']) ?>" alt="Foto de <?= escapar($servico['freelancer_nome']) ?>" />
              <?php else: ?>
                <span><?= escapar($inicial) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <strong><?= escapar($servico['freelancer_nome']) ?></strong>
              <span><?= !empty($servico['cidade']) ? escapar($servico['cidade']) : 'Profissional Workonnect' ?></span>
            </div>
            <?php if ($avaliacoes): ?>
              <span class="service-rating">&#9733; <?= number_format($notaMedia, 1, ',', '.') ?> (<?= count($avaliacoes) ?> avaliacoes)</span>
            <?php endif; ?>
          </div>

          <div class="service-detail-cover <?= escapar(classeCapa($servico['categoria'])) ?>">
            <?php if ($imagemExiste): ?>
              <img src="<?= escapar($servico['imagem']) ?>" alt="Capa do servico <?= escapar($servico['titulo']) ?>" />
            <?php else: ?>
              <span class="generated-cover">
                <b>Workonnect</b>
                <small><?= escapar($servico['categoria']) ?></small>
              </span>
            <?php endif; ?>
          </div>

          <section class="service-description">
            <h3>Sobre este serviço</h3>
            <p><?= nl2br(escapar($servico['descricao'])) ?></p>

            <?php if ($habilidadesServico): ?>
              <h3>Habilidades e ferramentas</h3>
              <div class="skill-list">
                <?php foreach ($habilidadesServico as $habilidade): ?>
                  <span><?= escapar($habilidade) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>

          <section class="freelancer-about">
            <h3>Conheça o profissional</h3>
            <div class="freelancer-about-heading">
              <div class="detail-avatar large">
                <?php if ($fotoExiste): ?>
                  <img src="<?= escapar($servico['freelancer_foto']) ?>" alt="Foto de <?= escapar($servico['freelancer_nome']) ?>" />
                <?php else: ?>
                  <span><?= escapar($inicial) ?></span>
                <?php endif; ?>
              </div>
              <div>
                <strong><?= escapar($servico['freelancer_nome']) ?></strong>
                <span><?= !empty($servico['cidade']) ? escapar($servico['cidade']) : 'Freelancer na Workonnect' ?></span>
              </div>
            </div>

            <?php if (!empty($servico['freelancer_descricao'])): ?>
              <p><?= nl2br(escapar($servico['freelancer_descricao'])) ?></p>
            <?php endif; ?>

            <?php if (!empty($servico['formacao'])): ?>
              <div class="professional-info">
                <strong>Formacao</strong>
                <p><?= nl2br(escapar($servico['formacao'])) ?></p>
              </div>
            <?php endif; ?>

            <?php if ($habilidadesFreelancer): ?>
              <div class="professional-info">
                <strong>Habilidades</strong>
                <div class="skill-list">
                  <?php foreach ($habilidadesFreelancer as $habilidade): ?>
                    <span><?= escapar($habilidade) ?></span>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </section>

          <section class="service-reviews">
            <h3>Avaliações dos clientes</h3>
            <?php if (($_GET['avaliado'] ?? '') === '1'): ?>
              <p class="app-notice is-success" role="status">Avaliação publicada.</p>
            <?php endif; ?>
            <?php if (!$avaliacoes): ?>
              <p class="dashboard-empty">Este servico ainda nao recebeu avaliacoes.</p>
            <?php else: ?>
              <div class="review-list">
                <?php foreach ($avaliacoes as $avaliacao): ?>
                  <article class="review-item">
                    <div><strong><?= escapar($avaliacao['cliente_nome']) ?></strong><span><?= str_repeat('&#9733;', (int) $avaliacao['nota']) ?></span></div>
                    <?php if (!empty($avaliacao['comentario'])): ?><p><?= nl2br(escapar($avaliacao['comentario'])) ?></p><?php endif; ?>
                    <small><?= date('d/m/Y', strtotime($avaliacao['criado_em'])) ?></small>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
        </article>

        <aside class="service-offer-panel">
          <span class="offer-label">Oferta inicial</span>
          <strong class="offer-price">R$ <?= number_format((float) $servico['preco'], 2, ',', '.') ?></strong>
          <p>Converse com o profissional para alinhar os detalhes do projeto.</p>
          <div class="offer-detail">
            <span>Prazo de entrega</span>
            <strong><?= (int) $servico['prazo_dias'] ?> dia<?= (int) $servico['prazo_dias'] === 1 ? '' : 's' ?></strong>
          </div>
          <?php if ($usuarioNome === null): ?>
            <a class="offer-button" href="login.php">Entrar para conversar</a>
          <?php elseif ($usuarioTipo === 'cliente'): ?>
            <form class="offer-chat-form" method="POST" action="iniciar-conversa.php">
              <input type="hidden" name="csrf_token" value="<?= escapar($_SESSION['csrf_conversa']) ?>" />
              <input type="hidden" name="servico_id" value="<?= (int) $servico['id'] ?>" />
              <button class="offer-button" type="submit">Conversar com o freelancer</button>
            </form>
            <form method="POST" action="favoritar.php">
              <input type="hidden" name="csrf_token" value="<?= escapar($_SESSION['csrf_favorito']) ?>" />
              <input type="hidden" name="servico_id" value="<?= (int) $servico['id'] ?>" />
              <button class="offer-secondary favorite-button" type="submit"><?= $favoritado ? 'Remover dos favoritos' : 'Salvar nos favoritos' ?></button>
            </form>
            <a class="report-link" href="denunciar.php?servico=<?= (int) $servico['id'] ?>">Denunciar anuncio</a>
          <?php else: ?>
            <a class="offer-button" href="pedidos.php">Ver pedidos e conversas</a>
          <?php endif; ?>
          <a class="offer-secondary" href="servicos.php">Continuar explorando</a>
        </aside>
      </div>
    </main>
  <?php endif; ?>

  <footer class="site-footer">
    <p>&copy; 2026 Workonnect. Todos os direitos reservados.</p>
  </footer>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
</body>
</html>
