<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

$usuarioNome = $_SESSION['usuario_nome'] ?? null;
$usuarioTipo = $_SESSION['usuario_tipo'] ?? null;

if (isset($_SESSION['usuario_id']) && $usuarioTipo === null) {
    $consultaTipo = $pdo->prepare('SELECT nome, tipo_conta FROM usuarios WHERE id = :id');
    $consultaTipo->execute([':id' => $_SESSION['usuario_id']]);
    $dadosUsuario = $consultaTipo->fetch();

    if ($dadosUsuario) {
        $usuarioNome = $dadosUsuario['nome'];
        $usuarioTipo = $dadosUsuario['tipo_conta'];
        $_SESSION['usuario_nome'] = $usuarioNome;
        $_SESSION['usuario_tipo'] = $usuarioTipo;
    }
}

$busca = trim((string) ($_GET['busca'] ?? ''));
$categorias = ['Design', 'Programacao e Tecnologia', 'Marketing Digital', 'Video e Animacao', 'Escrita e Traducao', 'Musica e Audio', 'Negocios'];
$categoria = trim((string) ($_GET['categoria'] ?? ''));
$categoria = in_array($categoria, $categorias, true) ? $categoria : '';
$precoMaximo = filter_input(INPUT_GET, 'preco_maximo', FILTER_VALIDATE_FLOAT);
$precoMaximo = $precoMaximo !== false && $precoMaximo > 0 ? (float) $precoMaximo : null;
$prazoMaximo = filter_input(INPUT_GET, 'prazo_maximo', FILTER_VALIDATE_INT);
$prazoMaximo = $prazoMaximo !== false && $prazoMaximo > 0 ? (int) $prazoMaximo : null;
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$pagina = max(1, $pagina);
$servicosPorPagina = 12;
$filtroSql = ' WHERE s.status = "ativo"';
$parametros = [];

if ($busca !== '') {
    $filtroSql .=
        ' AND (s.titulo LIKE :busca_titulo
               OR s.descricao LIKE :busca_descricao
               OR s.categoria LIKE :busca_categoria
               OR s.habilidades LIKE :busca_habilidades)';
    $termoBusca = '%' . $busca . '%';
    $parametros = [
        ':busca_titulo' => $termoBusca,
        ':busca_descricao' => $termoBusca,
        ':busca_categoria' => $termoBusca,
        ':busca_habilidades' => $termoBusca,
    ];
}

if ($categoria !== '') {
    $filtroSql .= ' AND s.categoria = :categoria';
    $parametros[':categoria'] = $categoria;
}

if ($precoMaximo !== null) {
    $filtroSql .= ' AND s.preco <= :preco_maximo';
    $parametros[':preco_maximo'] = $precoMaximo;
}

if ($prazoMaximo !== null) {
    $filtroSql .= ' AND s.prazo_dias <= :prazo_maximo';
    $parametros[':prazo_maximo'] = $prazoMaximo;
}

$sqlContagem = 'SELECT COUNT(*) FROM servicos s' . $filtroSql;
$consultaContagem = $pdo->prepare($sqlContagem);
$consultaContagem->execute($parametros);
$totalServicos = (int) $consultaContagem->fetchColumn();
$totalPaginas = max(1, (int) ceil($totalServicos / $servicosPorPagina));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $servicosPorPagina;

$sql =
    'SELECT s.id, s.titulo, s.categoria, s.preco, s.prazo_dias, s.imagem,
            u.nome AS freelancer_nome, p.foto AS freelancer_foto,
            COALESCE(AVG(a.nota), 0) AS nota_media, COUNT(a.id) AS total_avaliacoes
     FROM servicos s
     INNER JOIN usuarios u ON u.id = s.usuario_id
     LEFT JOIN perfis_freelancer p ON p.usuario_id = u.id
     LEFT JOIN avaliacoes a ON a.servico_id = s.id' .
     $filtroSql .
    ' GROUP BY s.id, u.nome, p.foto
      ORDER BY s.criado_em DESC, s.id DESC
      LIMIT :limite OFFSET :offset';
$consultaServicos = $pdo->prepare($sql);

foreach ($parametros as $nome => $valor) {
    $consultaServicos->bindValue($nome, $valor, PDO::PARAM_STR);
}

$consultaServicos->bindValue(':limite', $servicosPorPagina, PDO::PARAM_INT);
$consultaServicos->bindValue(':offset', $offset, PDO::PARAM_INT);
$consultaServicos->execute();
$servicos = $consultaServicos->fetchAll();

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function inicialNome(string $nome): string
{
    return mb_strtoupper(mb_substr(trim($nome), 0, 1, 'UTF-8'), 'UTF-8');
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

function urlPagina(int $numero, array $filtros): string
{
    $parametros = ['pagina' => $numero];

    foreach ($filtros as $nome => $valor) {
        if ($valor !== '' && $valor !== null) {
            $parametros[$nome] = $valor;
        }
    }

    return 'servicos.php?' . http_build_query($parametros);
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Explorar serviços - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>

<body>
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
      <a href="servicos.php" aria-current="page">Serviços</a>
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
      <a href="sobre.php">Sobre</a>
    </nav>
  </header>

  <main class="services-page">
    <section class="search-hero">
      <div class="search-content">
        <span class="eyebrow">Explore talentos digitais</span>
        <h2>Encontre o serviço ideal para o seu projeto</h2>
        <p>
          Pesquise por design, sites, marketing, edicao de video, escrita,
          programacao e outros servicos digitais.
        </p>

        <form class="search-box" method="GET" action="servicos.php">
          <input
            type="search"
            name="busca"
            value="<?= escapar($busca) ?>"
            placeholder="O que você precisa contratar?"
            aria-label="Pesquisar serviços"
          />
          <button type="submit">Pesquisar</button>
        </form>

        <form class="service-filters" method="GET" action="servicos.php">
          <input type="hidden" name="busca" value="<?= escapar($busca) ?>" />
          <label>Categoria
            <select name="categoria">
              <option value="">Todas</option>
              <?php foreach ($categorias as $opcao): ?>
                <option value="<?= escapar($opcao) ?>"<?= $categoria === $opcao ? ' selected' : '' ?>><?= escapar($opcao) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Preço máximo
            <input type="number" name="preco_maximo" min="1" step="0.01" value="<?= $precoMaximo !== null ? escapar((string) $precoMaximo) : '' ?>" placeholder="R$" />
          </label>
          <label>Prazo máximo
            <select name="prazo_maximo">
              <option value="">Qualquer prazo</option>
              <?php foreach ([3, 7, 15, 30] as $prazo): ?>
                <option value="<?= $prazo ?>"<?= $prazoMaximo === $prazo ? ' selected' : '' ?>>Até <?= $prazo ?> dias</option>
              <?php endforeach; ?>
            </select>
          </label>
          <button type="submit">Aplicar filtros</button>
          <a href="servicos.php<?= $busca !== '' ? '?busca=' . urlencode($busca) : '' ?>">Limpar</a>
        </form>
      </div>
    </section>

    <section class="services-results">
      <div class="services-results-heading">
        <div>
          <span class="results-label"><?= $busca !== '' ? 'Resultado da pesquisa' : 'Novos servicos' ?></span>
          <h2><?= $busca !== '' ? 'Serviços para "' . escapar($busca) . '"' : 'Descubra profissionais na Workonnect' ?></h2>
        </div>
        <?php if ($usuarioTipo === 'freelancer'): ?>
          <a class="publish-shortcut" href="publicar-servico.php">Publicar novo servico</a>
        <?php endif; ?>
      </div>

      <?php if ($servicos): ?>
        <div class="service-grid">
          <?php foreach ($servicos as $servico): ?>
            <?php
              $imagemExiste = !empty($servico['imagem']) && is_file(__DIR__ . '/' . $servico['imagem']);
              $fotoExiste = !empty($servico['freelancer_foto']) && is_file(__DIR__ . '/' . $servico['freelancer_foto']);
            ?>
            <article class="service-card">
              <a class="service-card-cover <?= escapar(classeCapa($servico['categoria'])) ?>" href="servico.php?id=<?= (int) $servico['id'] ?>">
                <?php if ($imagemExiste): ?>
                  <img src="<?= escapar($servico['imagem']) ?>" alt="Capa do servico <?= escapar($servico['titulo']) ?>" />
                <?php else: ?>
                  <span class="generated-cover">
                    <b>Workonnect</b>
                    <small><?= escapar($servico['categoria']) ?></small>
                  </span>
                <?php endif; ?>
              </a>

              <div class="service-card-body">
                <span class="service-category"><?= escapar($servico['categoria']) ?></span>
                <h3><a href="servico.php?id=<?= (int) $servico['id'] ?>"><?= escapar($servico['titulo']) ?></a></h3>

                <div class="service-author">
                  <div class="service-author-avatar">
                    <?php if ($fotoExiste): ?>
                      <img src="<?= escapar($servico['freelancer_foto']) ?>" alt="Foto de <?= escapar($servico['freelancer_nome']) ?>" />
                    <?php else: ?>
                      <span><?= escapar(inicialNome($servico['freelancer_nome'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <strong><?= escapar($servico['freelancer_nome']) ?></strong>
                </div>

                <div class="service-card-footer">
                  <span><?= (int) $servico['total_avaliacoes'] > 0 ? '&#9733; ' . number_format((float) $servico['nota_media'], 1, ',', '.') . ' (' . (int) $servico['total_avaliacoes'] . ')' : 'Novo' ?> · <?= (int) $servico['prazo_dias'] ?> dia<?= (int) $servico['prazo_dias'] === 1 ? '' : 's' ?></span>
                  <strong>A partir de R$ <?= number_format((float) $servico['preco'], 2, ',', '.') ?></strong>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPaginas > 1): ?>
          <nav class="pagination" aria-label="Paginação dos serviços">
            <?php if ($pagina > 1): ?>
              <a class="pagination-direction" href="<?= escapar(urlPagina($pagina - 1, ['busca' => $busca, 'categoria' => $categoria, 'preco_maximo' => $precoMaximo, 'prazo_maximo' => $prazoMaximo])) ?>">Anterior</a>
            <?php else: ?>
              <span class="pagination-direction disabled">Anterior</span>
            <?php endif; ?>

            <?php for ($numero = 1; $numero <= $totalPaginas; $numero++): ?>
              <a
                class="pagination-number<?= $numero === $pagina ? ' active' : '' ?>"
                href="<?= escapar(urlPagina($numero, ['busca' => $busca, 'categoria' => $categoria, 'preco_maximo' => $precoMaximo, 'prazo_maximo' => $prazoMaximo])) ?>"
                <?= $numero === $pagina ? 'aria-current="page"' : '' ?>
              ><?= $numero ?></a>
            <?php endfor; ?>

            <?php if ($pagina < $totalPaginas): ?>
              <a class="pagination-direction" href="<?= escapar(urlPagina($pagina + 1, ['busca' => $busca, 'categoria' => $categoria, 'preco_maximo' => $precoMaximo, 'prazo_maximo' => $prazoMaximo])) ?>">Proxima</a>
            <?php else: ?>
              <span class="pagination-direction disabled">Proxima</span>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty-state">
          <h3>Nenhum serviço encontrado</h3>
          <p><?= $busca !== '' ? 'Tente pesquisar com outras palavras.' : 'Os primeiros servicos publicados aparecerao aqui.' ?></p>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer">
    <p>&copy; 2026 Workonnect. Todos os direitos reservados.</p>
  </footer>
  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
</body>
</html>
