<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: servicos.php');
    exit;
}

$mensagem = '';
$tipoMensagem = 'error';
$painelAtivo = ($_GET['painel'] ?? '') === 'register' ? 'register' : 'login';
$emailLogin = '';
$nomeCadastro = '';
$emailCadastro = '';
$tipoSolicitado = $_GET['tipo'] ?? 'cliente';
$tipoCadastro = in_array($tipoSolicitado, ['cliente', 'freelancer'], true)
    ? $tipoSolicitado
    : 'cliente';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'cadastro') {
        $painelAtivo = 'register';
        $nomeCadastro = trim($_POST['nome'] ?? '');
        $emailCadastro = strtolower(trim($_POST['email'] ?? ''));
        $senha = $_POST['senha'] ?? '';
        $tipoCadastro = $_POST['tipo_conta'] ?? '';

        if ($nomeCadastro === '' || $emailCadastro === '' || $senha === '') {
            $mensagem = 'Preencha todos os campos.';
        } elseif (!in_array($tipoCadastro, ['cliente', 'freelancer'], true)) {
            $mensagem = 'Escolha como você quer usar a Workonnect.';
        } elseif (!filter_var($emailCadastro, FILTER_VALIDATE_EMAIL)) {
            $mensagem = 'Digite um e-mail válido.';
        } elseif (strlen($senha) < 6) {
            $mensagem = 'A senha precisa ter pelo menos 6 caracteres.';
        } else {
            $consulta = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email');
            $consulta->execute([':email' => $emailCadastro]);

            if ($consulta->fetch()) {
                $mensagem = 'Este e-mail já está cadastrado.';
            } else {
                $cadastro = $pdo->prepare(
                    'INSERT INTO usuarios (nome, email, senha, tipo_conta)
                     VALUES (:nome, :email, :senha, :tipo_conta)'
                );

                $cadastro->execute([
                    ':nome' => $nomeCadastro,
                    ':email' => $emailCadastro,
                    ':senha' => password_hash($senha, PASSWORD_DEFAULT),
                    ':tipo_conta' => $tipoCadastro,
                ]);

                $mensagem = 'Conta criada! Agora você pode entrar.';
                $tipoMensagem = 'success';
                $painelAtivo = 'login';
                $emailLogin = $emailCadastro;
                $nomeCadastro = '';
                $emailCadastro = '';
            }
        }
    } elseif ($acao === 'login') {
        $emailLogin = strtolower(trim($_POST['email'] ?? ''));
        $senha = $_POST['senha'] ?? '';

        if ($emailLogin === '' || $senha === '') {
            $mensagem = 'Preencha todos os campos.';
        } else {
            $consulta = $pdo->prepare(
                'SELECT id, nome, email, senha, tipo_conta, administrador, status_conta FROM usuarios WHERE email = :email'
            );
            $consulta->execute([':email' => $emailLogin]);
            $usuario = $consulta->fetch();

            if ($usuario && $usuario['status_conta'] === 'bloqueado') {
                $mensagem = 'Esta conta está bloqueada. Entre em contato com a administração.';
            } elseif ($usuario && password_verify($senha, $usuario['senha'])) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_tipo'] = $usuario['tipo_conta'];
                $_SESSION['usuario_admin'] = (int) $usuario['administrador'];

                header('Location: servicos.php');
                exit;
            }

            $mensagem = 'E-mail ou senha invalidos.';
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
  <title>Entrar - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>" />
</head>

<body class="login-body">
  <main class="login-page">
    <section class="login-box" aria-labelledby="auth-title">
      <a class="login-brand" href="index.php">Workonnect</a>

      <div class="auth-panel<?= $painelAtivo === 'login' ? ' active' : '' ?>" data-panel="login">
        <div class="login-heading">
          <h1 id="auth-title">Entrar</h1>
          <p>Acesse sua conta para contratar ou publicar serviços.</p>
        </div>

        <form class="auth-form" method="POST" action="login.php" data-auth-form novalidate>
          <input type="hidden" name="acao" value="login" />
          <p class="form-feedback<?= $mensagem !== '' && $painelAtivo === 'login' ? ' visible ' . escapar($tipoMensagem) : '' ?>" role="alert" aria-live="polite"><?= $painelAtivo === 'login' ? escapar($mensagem) : '' ?></p>

          <div class="form-group">
            <span class="error-message"></span>
            <label for="loginEmail">E-mail</label>
            <input type="email" id="loginEmail" name="email" value="<?= escapar($emailLogin) ?>" placeholder="seuemail@exemplo.com" autocomplete="email" required />
          </div>

          <div class="form-group">
            <span class="error-message"></span>
            <label for="loginPassword">Senha</label>
            <input type="password" id="loginPassword" name="senha" placeholder="Digite sua senha" autocomplete="current-password" required />
          </div>

          <button class="login-button" type="submit">Entrar</button>
        </form>

        <a class="forgot-password" href="esqueci-senha.php">Esqueci minha senha</a>

        <p class="login-footer-text">
          Ainda não tem conta?
          <button class="switch-link" type="button" data-switch-panel="register">Criar conta</button>
        </p>
      </div>

      <div class="auth-panel<?= $painelAtivo === 'register' ? ' active' : '' ?>" data-panel="register">
        <div class="login-heading">
          <h1>Criar conta</h1>
          <p>Crie seu perfil para encontrar serviços ou vender seu talento.</p>
        </div>

        <form class="auth-form" method="POST" action="login.php" data-auth-form novalidate>
          <input type="hidden" name="acao" value="cadastro" />
          <p class="form-feedback<?= $mensagem !== '' && $painelAtivo === 'register' ? ' visible ' . escapar($tipoMensagem) : '' ?>" role="alert" aria-live="polite"><?= $painelAtivo === 'register' ? escapar($mensagem) : '' ?></p>

          <fieldset class="account-type-field">
            <legend>Tipo de conta</legend>
            <div class="account-type-options">
              <label class="account-type-option">
                <input type="radio" name="tipo_conta" value="cliente"<?= $tipoCadastro === 'cliente' ? ' checked' : '' ?> required />
                <span>Contratar serviços</span>
              </label>
              <label class="account-type-option">
                <input type="radio" name="tipo_conta" value="freelancer"<?= $tipoCadastro === 'freelancer' ? ' checked' : '' ?> required />
                <span>Oferecer serviços</span>
              </label>
            </div>
            <span class="error-message account-type-error"></span>
          </fieldset>

          <div class="form-group">
            <span class="error-message"></span>
            <label for="registerName">Nome</label>
            <input type="text" id="registerName" name="nome" value="<?= escapar($nomeCadastro) ?>" placeholder="Seu nome completo" autocomplete="name" maxlength="100" required />
          </div>

          <div class="form-group">
            <span class="error-message"></span>
            <label for="registerEmail">E-mail</label>
            <input type="email" id="registerEmail" name="email" value="<?= escapar($emailCadastro) ?>" placeholder="seuemail@exemplo.com" autocomplete="email" maxlength="150" required />
          </div>

          <div class="form-group">
            <span class="error-message"></span>
            <label for="registerPassword">Senha</label>
            <input type="password" id="registerPassword" name="senha" placeholder="Crie uma senha" autocomplete="new-password" minlength="6" required />
          </div>

          <button class="login-button" type="submit">Criar conta</button>
        </form>

        <p class="login-footer-text">
          Ja tem uma conta?
          <button class="switch-link" type="button" data-switch-panel="login">Entrar</button>
        </p>
      </div>
    </section>
  </main>

  <script src="assets/js/login.js?v=<?= filemtime(__DIR__ . '/assets/js/login.js') ?>"></script>
</body>
</html>
