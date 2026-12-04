<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$consultaUsuario = $pdo->prepare(
    'SELECT id, nome, email, tipo_conta FROM usuarios WHERE id = :id'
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

$consultaPerfil = $pdo->prepare(
    'SELECT cidade, telefone, descricao, formacao, habilidades, foto
     FROM perfis_freelancer
     WHERE usuario_id = :usuario_id'
);
$consultaPerfil->execute([':usuario_id' => $usuario['id']]);
$perfil = $consultaPerfil->fetch() ?: [
    'cidade' => '',
    'telefone' => '',
    'descricao' => '',
    'formacao' => '',
    'habilidades' => '',
    'foto' => '',
];

$mensagem = '';
$tipoMensagem = 'error';

if (!isset($_SESSION['csrf_perfil'])) {
    $_SESSION['csrf_perfil'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_perfil'], $token)) {
        $mensagem = 'Nao foi possivel validar o formulario. Atualize a pagina.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $cidade = trim($_POST['cidade'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $formacao = trim($_POST['formacao'] ?? '');
        $habilidades = trim($_POST['habilidades'] ?? '');

        if ($nome === '') {
            $mensagem = 'Informe o seu nome.';
        } elseif (mb_strlen($nome) > 100) {
            $mensagem = 'O nome deve ter no maximo 100 caracteres.';
        } elseif (mb_strlen($cidade) > 100 || mb_strlen($telefone) > 30) {
            $mensagem = 'Cidade ou telefone excedeu o limite permitido.';
        } elseif (mb_strlen($descricao) > 2000) {
            $mensagem = 'A descricao deve ter no maximo 2000 caracteres.';
        } elseif (mb_strlen($formacao) > 1000 || mb_strlen($habilidades) > 1000) {
            $mensagem = 'Formacao ou habilidades excederam o limite permitido.';
        }

        $fotoAtual = $perfil['foto'] ?? '';
        $fotoNova = $fotoAtual;
        $arquivoNovoAbsoluto = null;
        $upload = $_FILES['foto'] ?? null;

        if ($mensagem === '' && $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $mensagem = 'Nao foi possivel enviar a foto.';
            } elseif ($upload['size'] > 2 * 1024 * 1024) {
                $mensagem = 'A foto deve ter no maximo 2 MB.';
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
                    $diretorioRelativo = 'assets/uploads/perfis';
                    $diretorioAbsoluto = __DIR__ . '/' . $diretorioRelativo;
                    $nomeArquivo = bin2hex(random_bytes(16)) . '.' . $extensoes[$mime];
                    $arquivoNovoAbsoluto = $diretorioAbsoluto . '/' . $nomeArquivo;

                    if (!is_dir($diretorioAbsoluto)
                        && !mkdir($diretorioAbsoluto, 0755, true)
                        && !is_dir($diretorioAbsoluto)) {
                        $mensagem = 'Nao foi possivel preparar o envio da foto.';
                    } elseif (!move_uploaded_file($upload['tmp_name'], $arquivoNovoAbsoluto)) {
                        $mensagem = 'Nao foi possivel salvar a foto.';
                    } else {
                        $fotoNova = $diretorioRelativo . '/' . $nomeArquivo;
                    }
                }
            }
        }

        if ($mensagem === '') {
            try {
                $pdo->beginTransaction();

                $atualizaUsuario = $pdo->prepare(
                    'UPDATE usuarios SET nome = :nome WHERE id = :id'
                );
                $atualizaUsuario->execute([
                    ':nome' => $nome,
                    ':id' => $usuario['id'],
                ]);

                $salvaPerfil = $pdo->prepare(
                    'INSERT INTO perfis_freelancer
                        (usuario_id, cidade, telefone, descricao, formacao, habilidades, foto)
                     VALUES
                        (:usuario_id, :cidade, :telefone, :descricao, :formacao, :habilidades, :foto)
                     ON DUPLICATE KEY UPDATE
                        cidade = VALUES(cidade),
                        telefone = VALUES(telefone),
                        descricao = VALUES(descricao),
                        formacao = VALUES(formacao),
                        habilidades = VALUES(habilidades),
                        foto = VALUES(foto)'
                );
                $salvaPerfil->execute([
                    ':usuario_id' => $usuario['id'],
                    ':cidade' => $cidade,
                    ':telefone' => $telefone,
                    ':descricao' => $descricao,
                    ':formacao' => $formacao,
                    ':habilidades' => $habilidades,
                    ':foto' => $fotoNova !== '' ? $fotoNova : null,
                ]);

                $pdo->commit();

                $usuario['nome'] = $nome;
                $_SESSION['usuario_nome'] = $nome;
                $perfil = [
                    'cidade' => $cidade,
                    'telefone' => $telefone,
                    'descricao' => $descricao,
                    'formacao' => $formacao,
                    'habilidades' => $habilidades,
                    'foto' => $fotoNova,
                ];
                $mensagem = 'Perfil atualizado com sucesso.';
                $tipoMensagem = 'success';
            } catch (PDOException $erro) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($arquivoNovoAbsoluto && is_file($arquivoNovoAbsoluto)) {
                    unlink($arquivoNovoAbsoluto);
                }

                $mensagem = 'Nao foi possivel salvar o perfil.';
            }
        }
    }
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

$fotoPerfil = $perfil['foto'] ?? '';
$fotoExiste = $fotoPerfil !== '' && is_file(__DIR__ . '/' . $fotoPerfil);
$inicial = mb_strtoupper(mb_substr(trim($usuario['nome']), 0, 1, 'UTF-8'), 'UTF-8');

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Perfil profissional - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>

<body class="profile-body">
  <header class="site-header">
    <h1>Workonnect</h1>

    <button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mainMenu" aria-label="Abrir menu" title="Menu">
      <span></span><span></span><span></span>
    </button>

    <nav class="main-nav" id="mainMenu" aria-label="Menu principal">
      <span class="nav-user">Ola, <?= escapar($usuario['nome']) ?></span>
      <a href="index.php">Inicio</a>
      <a href="servicos.php">Servicos</a>
      <a href="publicar-servico.php">Publicar servico</a>
      <a href="perfil.php" aria-current="page">Perfil</a>
      <a href="pedidos.php">Pedidos</a>
      <a href="logout.php">Sair</a>
    </nav>
  </header>

  <main class="profile-page">
    <section class="profile-hero">
      <div>
        <span class="eyebrow">Area do freelancer</span>
        <h2>Perfil profissional</h2>
        <p>Apresente sua experiencia e ajude clientes a conhecerem o seu trabalho.</p>
      </div>
    </section>

    <form class="profile-form" method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= escapar($_SESSION['csrf_perfil']) ?>" />
      <input type="hidden" name="MAX_FILE_SIZE" value="2097152" />

      <aside class="profile-sidebar">
        <div class="profile-avatar">
          <img
            id="profilePreview"
            src="<?= $fotoExiste ? escapar($fotoPerfil) : '' ?>"
            alt="Foto de perfil de <?= escapar($usuario['nome']) ?>"
            <?= $fotoExiste ? '' : 'hidden' ?>
          />
          <span id="profileInitial" <?= $fotoExiste ? 'hidden' : '' ?>><?= escapar($inicial) ?></span>
        </div>

        <label class="profile-photo-label" for="profilePhoto">Foto de perfil</label>
        <input
          class="profile-photo-input"
          type="file"
          id="profilePhoto"
          name="foto"
          accept="image/jpeg,image/png,image/webp"
        />
        <p id="photoError" class="profile-photo-error" aria-live="polite"></p>
        <p class="profile-photo-hint">JPEG, PNG ou WebP. Maximo de 2 MB.</p>
        <span class="profile-account-type">Conta freelancer</span>
      </aside>

      <section class="profile-content" aria-labelledby="profile-details-title">
        <div class="profile-content-heading">
          <h3 id="profile-details-title">Informacoes profissionais</h3>
          <p>Os dados abaixo formarao o seu perfil na Workonnect.</p>
        </div>

        <p class="form-feedback<?= $mensagem !== '' ? ' visible ' . escapar($tipoMensagem) : '' ?>" role="alert" aria-live="polite"><?= escapar($mensagem) ?></p>

        <div class="profile-fields">
          <div class="profile-field">
            <label for="profileName">Nome completo</label>
            <input type="text" id="profileName" name="nome" value="<?= escapar($usuario['nome']) ?>" maxlength="100" required />
          </div>

          <div class="profile-field">
            <label for="profileEmail">E-mail</label>
            <input type="email" id="profileEmail" value="<?= escapar($usuario['email']) ?>" readonly />
          </div>

          <div class="profile-grid">
            <div class="profile-field">
              <label for="profileCity">Cidade e estado</label>
              <input type="text" id="profileCity" name="cidade" value="<?= escapar($perfil['cidade'] ?? '') ?>" maxlength="100" placeholder="Ex.: Sao Paulo, SP" />
            </div>

            <div class="profile-field">
              <label for="profilePhone">Telefone</label>
              <input type="tel" id="profilePhone" name="telefone" value="<?= escapar($perfil['telefone'] ?? '') ?>" maxlength="30" placeholder="Ex.: (11) 99999-9999" />
            </div>
          </div>

          <div class="profile-field">
            <label for="profileDescription">Descricao profissional</label>
            <textarea id="profileDescription" name="descricao" rows="5" maxlength="2000" placeholder="Conte sobre sua experiencia, seu trabalho e seus diferenciais."><?= escapar($perfil['descricao'] ?? '') ?></textarea>
          </div>

          <div class="profile-field">
            <label for="profileEducation">Formacao</label>
            <textarea id="profileEducation" name="formacao" rows="3" maxlength="1000" placeholder="Cursos, faculdade, certificacoes ou outras formacoes."><?= escapar($perfil['formacao'] ?? '') ?></textarea>
          </div>

          <div class="profile-field">
            <label for="profileSkills">Habilidades</label>
            <textarea id="profileSkills" name="habilidades" rows="3" maxlength="1000" placeholder="Ex.: Design grafico, WordPress, edicao de video."><?= escapar($perfil['habilidades'] ?? '') ?></textarea>
          </div>
        </div>

        <button class="profile-submit" type="submit">Salvar perfil</button>
      </section>
    </form>
  </main>

  <script src="assets/js/menu.js?v=<?= filemtime(__DIR__ . '/assets/js/menu.js') ?>"></script>
  <script src="assets/js/perfil.js?v=<?= filemtime(__DIR__ . '/assets/js/perfil.js') ?>"></script>
</body>
</html>
