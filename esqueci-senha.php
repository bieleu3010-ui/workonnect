<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/conexao.php';

$mensagem = '';
$linkLocal = '';
$erro = false;
$modoFeira = getenv('WORKONNECT_MODO_FEIRA') === '1';
$acessoLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Digite um e-mail válido.';
        $erro = true;
    } else {
        $consulta = $pdo->prepare('SELECT id, nome FROM usuarios WHERE email = :email AND status_conta = "ativo"');
        $consulta->execute([':email' => $email]);
        $usuario = $consulta->fetch();

        if ($usuario) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE recuperacoes_senha SET usado_em = NOW() WHERE usuario_id = :id AND usado_em IS NULL')
                ->execute([':id' => $usuario['id']]);
            $pdo->prepare('INSERT INTO recuperacoes_senha (usuario_id, token_hash, expira_em)
                          VALUES (:id, :hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([':id' => $usuario['id'], ':hash' => hash('sha256', $token)]);

            $linkLocal = 'redefinir-senha.php?token=' . urlencode($token);
            if (!$modoFeira) {
                $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
                $linkEmail = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base . '/' . $linkLocal;
                @mail(
                    $email,
                    'Redefinicao de senha - Workonnect',
                    "Olá {$usuario['nome']},\n\nRedefina sua senha em: $linkEmail\n\nO link expira em 1 hora.",
                    "From: no-reply@workonnect.local\r\nContent-Type: text/plain; charset=UTF-8"
                );
            }
        }

        $mensagem = $modoFeira
            ? 'Solicitação recebida no ambiente de demonstração.'
            : 'Se o e-mail estiver cadastrado, você receberá as instruções de recuperação.';
    }
}

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Recuperar senha - Workonnect</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="login-body">
  <main class="login-page">
    <section class="login-box">
      <a class="login-brand" href="index.php">Workonnect</a>
      <div class="login-heading">
        <h1>Recuperar senha</h1>
        <p><?= $modoFeira ? 'No modo feira, a recuperação funciona por link local, sem envio de e-mail.' : 'Informe o e-mail usado na sua conta.' ?></p>
      </div>
      <?php if ($mensagem !== ''): ?>
        <p class="app-notice <?= $erro ? 'is-error' : 'is-success' ?>" role="<?= $erro ? 'alert' : 'status' ?>"><?= e($mensagem) ?></p>
      <?php endif; ?>
      <form class="auth-form" method="post">
        <div class="form-group">
          <label for="email">E-mail</label>
          <input id="email" name="email" type="email" required autocomplete="email">
        </div>
        <button class="login-button" type="submit"><?= $modoFeira ? 'Solicitar link local' : 'Enviar link' ?></button>
      </form>
      <?php if ($linkLocal !== '' && $acessoLocal): ?>
        <div class="local-reset-link">
          <strong>Teste local</strong>
          <p><a href="<?= e($linkLocal) ?>">Redefinir minha senha</a></p>
        </div>
      <?php endif; ?>
      <p class="login-footer-text"><a href="login.php">Voltar para entrar</a></p>
    </section>
  </main>
</body>
</html>
