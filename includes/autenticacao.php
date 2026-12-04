<?php

declare(strict_types=1);

function usuarioAutenticado(PDO $pdo): array
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }

    $consulta = $pdo->prepare(
        'SELECT id, nome, email, tipo_conta, administrador, status_conta
         FROM usuarios WHERE id = :id'
    );
    $consulta->execute([':id' => $_SESSION['usuario_id']]);
    $usuario = $consulta->fetch();

    if (!$usuario || $usuario['status_conta'] !== 'ativo') {
        session_unset();
        session_destroy();
        header('Location: login.php?bloqueado=1');
        exit;
    }

    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_tipo'] = $usuario['tipo_conta'];
    $_SESSION['usuario_admin'] = (int) $usuario['administrador'];
    return $usuario;
}

function exigirFreelancer(array $usuario): void
{
    if ($usuario['tipo_conta'] !== 'freelancer') {
        header('Location: painel-cliente.php');
        exit;
    }
}

function exigirCliente(array $usuario): void
{
    if ($usuario['tipo_conta'] !== 'cliente') {
        header('Location: painel-freelancer.php');
        exit;
    }
}

function exigirAdministrador(array $usuario): void
{
    if ((int) $usuario['administrador'] !== 1) {
        header('Location: servicos.php');
        exit;
    }
}

function h(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}
