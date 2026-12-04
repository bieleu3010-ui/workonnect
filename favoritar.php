<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/autenticacao.php';
$usuario = usuarioAutenticado($pdo);
exigirCliente($usuario);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: servicos.php'); exit; }
$servicoId = filter_input(INPUT_POST, 'servico_id', FILTER_VALIDATE_INT);
$token = (string) ($_POST['csrf_token'] ?? '');
if (!$servicoId || !isset($_SESSION['csrf_favorito']) || !hash_equals($_SESSION['csrf_favorito'], $token)) { header('Location: servicos.php'); exit; }
$existe = $pdo->prepare('SELECT id FROM favoritos WHERE usuario_id = :usuario AND servico_id = :servico');
$existe->execute([':usuario' => $usuario['id'], ':servico' => $servicoId]);
if ($favoritoId = $existe->fetchColumn()) {
    $remove = $pdo->prepare('DELETE FROM favoritos WHERE id = :id AND usuario_id = :usuario');
    $remove->execute([':id' => $favoritoId, ':usuario' => $usuario['id']]);
} else {
    $adiciona = $pdo->prepare('INSERT IGNORE INTO favoritos (usuario_id, servico_id) SELECT :usuario, id FROM servicos WHERE id = :servico AND status = "ativo"');
    $adiciona->execute([':usuario' => $usuario['id'], ':servico' => $servicoId]);
}
$_SESSION['csrf_favorito'] = bin2hex(random_bytes(32));
header('Location: servico.php?id=' . $servicoId); exit;
