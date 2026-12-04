<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$consultaUsuario = $pdo->prepare(
    'SELECT id, nome, tipo_conta FROM usuarios WHERE id = :id'
);
$consultaUsuario->execute([':id' => $_SESSION['usuario_id']]);
$usuario = $consultaUsuario->fetch();

if (!$usuario) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($usuario['tipo_conta'] !== 'freelancer') {
    header('Location: servicos.php');
    exit;
}

$_SESSION['usuario_nome'] = $usuario['nome'];
$_SESSION['usuario_tipo'] = $usuario['tipo_conta'];

if (!isset($_SESSION['csrf_servico'])) {
    $_SESSION['csrf_servico'] = bin2hex(random_bytes(32));
}

$categorias = [
    'Design',
    'Programacao e Tecnologia',
    'Marketing Digital',
    'Video e Animacao',
    'Escrita e Traducao',
    'Musica e Audio',
    'Negocios',
];

$dados = [
    'titulo' => '',
    'categoria' => '',
    'descricao' => '',
    'preco' => '',
    'prazo_dias' => '7',
    'habilidades' => '',
];
$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($dados as $campo => $valor) {
        $dados[$campo] = trim((string) ($_POST[$campo] ?? ''));
    }

    $token = (string) ($_POST['csrf_token'] ?? '');
    $precoNormalizado = str_replace(',', '.', $dados['preco']);
    $preco = filter_var($precoNormalizado, FILTER_VALIDATE_FLOAT);
    $prazo = filter_var($dados['prazo_dias'], FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_servico'], $token)) {
        $mensagem = 'Nao foi possivel validar o formulario. Atualize a pagina.';
    } elseif ($dados['titulo'] === '' || $dados['categoria'] === '' || $dados['descricao'] === ''
        || $dados['preco'] === '' || $dados['prazo_dias'] === '') {
        $mensagem = 'Preencha todos os campos obrigatorios.';
    } elseif (mb_strlen($dados['titulo']) > 150) {
        $mensagem = 'O titulo deve ter no maximo 150 caracteres.';
    } elseif (!in_array($dados['categoria'], $categorias, true)) {
        $mensagem = 'Escolha uma categoria valida.';
    } elseif (mb_strlen($dados['descricao']) > 4000) {
        $mensagem = 'A descricao deve ter no maximo 4000 caracteres.';
    } elseif ($preco === false || $preco <= 0 || $preco > 99999999.99) {
        $mensagem = 'Informe um preco valido e maior que zero.';
    } elseif ($prazo === false || $prazo < 1 || $prazo > 90) {
        $mensagem = 'O prazo deve estar entre 1 e 90 dias.';
    } elseif (mb_strlen($dados['habilidades']) > 500) {
        $mensagem = 'As habilidades devem ter no maximo 500 caracteres.';
    }

    $upload = $_FILES['imagem'] ?? null;
    $arquivoNovoAbsoluto = null;
    $imagemRelativa = null;

    if ($mensagem === '') {
        if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) {
            $mensagem = 'Escolha uma imagem de capa para o servico.';
        } elseif ($upload['error'] !== UPLOAD_ERR_OK) {
            $mensagem = 'Nao foi possivel enviar a imagem de capa.';
        } elseif ($upload['size'] > 5 * 1024 * 1024) {
            $mensagem = 'A imagem de capa deve ter no maximo 5 MB.';
        } elseif (!is_uploaded_file($upload['tmp_name'])) {
            $mensagem = 'O arquivo enviado nao e valido.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($upload['tmp_name']);
            $extensoes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($extensoes[$mime])) {
                $mensagem = 'Use uma imagem JPEG, PNG ou WebP.';
            } else {
                $diretorioRelativo = 'assets/uploads/servicos';
                $diretorioAbsoluto = __DIR__ . '/' . $diretorioRelativo;
                $nomeArquivo = bin2hex(random_bytes(16)) . '.' . $extensoes[$mime];
                $arquivoNovoAbsoluto = $diretorioAbsoluto . '/' . $nomeArquivo;

                if (!is_dir($diretorioAbsoluto)
                    && !mkdir($diretorioAbsoluto, 0755, true)
                    && !is_dir($diretorioAbsoluto)) {
                    $mensagem = 'Nao foi possivel preparar o envio da imagem.';
                } elseif (!move_uploaded_file($upload['tmp_name'], $arquivoNovoAbsoluto)) {
                    $mensagem = 'Nao foi possivel salvar a imagem de capa.';
                } else {
                    $imagemRelativa = $diretorioRelativo . '/' . $nomeArquivo;
                }
            }
        }
    }

    if ($mensagem === '' && $imagemRelativa !== null) {
        try {
            $insereServico = $pdo->prepare(
                'INSERT INTO servicos
                    (usuario_id, titulo, descricao, categoria, preco, prazo_dias, habilidades, imagem)
                 VALUES
                    (:usuario_id, :titulo, :descricao, :categoria, :preco, :prazo_dias, :habilidades, :imagem)'
            );
            $insereServico->execute([
                ':usuario_id' => $usuario['id'],
                ':titulo' => $dados['titulo'],
                ':descricao' => $dados['descricao'],
                ':categoria' => $dados['categoria'],
                ':preco' => number_format((float) $preco, 2, '.', ''),
                ':prazo_dias' => $prazo,
                ':habilidades' => $dados['habilidades'] !== '' ? $dados['habilidades'] : null,
                ':imagem' => $imagemRelativa,
            ]);

            $servicoId = (int) $pdo->lastInsertId();
            $_SESSION['csrf_servico'] = bin2hex(random_bytes(32));
            header('Location: servico.php?id=' . $servicoId);
            exit;
        } catch (PDOException $erro) {
            if ($arquivoNovoAbsoluto && is_file($arquivoNovoAbsoluto)) {
                unlink($arquivoNovoAbsoluto);
            }

            $mensagem = 'Nao foi possivel publicar o servico.';
        }
    }
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Publicar servico - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>
<body class="publish-body">
  <header class="site-header">
    <h1>Workonnect</h1>
    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
      <span></span><span></span><span></span>
    </button>
    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <span class="nav-user">Ola, <?= escapar($usuario['nome']) ?></span>
      <a href="index.php">Inicio</a>
      <a href="servicos.php">Servicos</a>
      <a href="publicar-servico.php" aria-current="page">Publicar servico</a>
      <a href="perfil.php">Perfil</a>
      <a href="pedidos.php">Pedidos</a>
      <a href="logout.php">Sair</a>
    </nav>
  </header>

  <main class="publish-page">
    <section class="publish-heading">
      <span class="eyebrow">Area do freelancer</span>
      <h2>Publique um novo servico</h2>
      <p>Apresente sua oferta com clareza para que os clientes encontrem o trabalho certo.</p>
    </section>

    <form class="publish-form" method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= escapar($_SESSION['csrf_servico']) ?>" />
      <input type="hidden" name="MAX_FILE_SIZE" value="5242880" />

      <section class="publish-fields" aria-labelledby="service-information-title">
        <div class="publish-section-title">
          <span>1</span>
          <div>
            <h3 id="service-information-title">Informacoes do servico</h3>
            <p>Defina o que voce oferece e como o trabalho sera entregue.</p>
          </div>
        </div>

        <p class="form-feedback<?= $mensagem !== '' ? ' visible' : '' ?>" role="alert" aria-live="polite"><?= escapar($mensagem) ?></p>

        <div class="publish-field">
          <label for="serviceTitle">Titulo do servico <strong>*</strong></label>
          <input type="text" id="serviceTitle" name="titulo" value="<?= escapar($dados['titulo']) ?>" maxlength="150" placeholder="Ex.: Vou criar um site profissional para sua empresa" required />
        </div>

        <div class="publish-field">
          <label for="serviceCategory">Categoria <strong>*</strong></label>
          <select id="serviceCategory" name="categoria" required>
            <option value="">Selecione uma categoria</option>
            <?php foreach ($categorias as $categoria): ?>
              <option value="<?= escapar($categoria) ?>" <?= $dados['categoria'] === $categoria ? 'selected' : '' ?>><?= escapar($categoria) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="publish-field">
          <label for="serviceDescription">Descricao <strong>*</strong></label>
          <textarea id="serviceDescription" name="descricao" rows="8" maxlength="4000" placeholder="Explique o que esta incluido, como voce trabalha e qual resultado o cliente recebera." required><?= escapar($dados['descricao']) ?></textarea>
          <small>Maximo de 4000 caracteres.</small>
        </div>

        <div class="publish-grid">
          <div class="publish-field">
            <label for="servicePrice">Preco inicial (R$) <strong>*</strong></label>
            <input type="text" inputmode="decimal" id="servicePrice" name="preco" value="<?= escapar($dados['preco']) ?>" placeholder="Ex.: 350,00" required />
          </div>

          <div class="publish-field">
            <label for="serviceDeadline">Prazo de entrega <strong>*</strong></label>
            <div class="input-suffix">
              <input type="number" id="serviceDeadline" name="prazo_dias" value="<?= escapar($dados['prazo_dias']) ?>" min="1" max="90" required />
              <span>dias</span>
            </div>
          </div>
        </div>

        <div class="publish-field">
          <label for="serviceSkills">Habilidades relacionadas</label>
          <input type="text" id="serviceSkills" name="habilidades" value="<?= escapar($dados['habilidades']) ?>" maxlength="500" placeholder="Ex.: WordPress, HTML, design responsivo" />
          <small>Separe as habilidades por virgulas.</small>
        </div>
      </section>

      <aside class="publish-cover">
        <div class="publish-section-title compact">
          <span>2</span>
          <div>
            <h3>Imagem de capa</h3>
            <p>Mostre visualmente o seu trabalho.</p>
          </div>
        </div>

        <label class="cover-dropzone" for="serviceCover">
          <img id="serviceCoverPreview" alt="Previa da capa do servico" hidden />
          <span id="serviceCoverPlaceholder">
            <b>Selecionar imagem</b>
            <small>JPEG, PNG ou WebP. Maximo de 5 MB.</small>
          </span>
        </label>
        <input class="cover-input" type="file" id="serviceCover" name="imagem" accept="image/jpeg,image/png,image/webp" required />
        <p id="serviceCoverError" class="cover-error" aria-live="polite"></p>

        <div class="publish-summary">
          <span>Seu anuncio sera exibido na busca da Workonnect.</span>
          <button type="submit">Publicar servico</button>
        </div>
      </aside>
    </form>
  </main>

  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
  <script src="assets/js/publicar-servico.js?v=<?= filemtime(__DIR__ . '/assets/js/publicar-servico.js') ?>"></script>
</body>
</html>
