<?php

declare(strict_types=1);

function criarNotificacao(
    PDO $pdo,
    int $usuarioId,
    string $tipo,
    string $titulo,
    string $mensagem,
    ?string $link = null
): void {
    $insere = $pdo->prepare(
        'INSERT INTO notificacoes (usuario_id, tipo, titulo, mensagem, link)
         VALUES (:usuario_id, :tipo, :titulo, :mensagem, :link)'
    );
    $insere->execute([
        ':usuario_id' => $usuarioId,
        ':tipo' => mb_substr($tipo, 0, 40),
        ':titulo' => mb_substr($titulo, 0, 120),
        ':mensagem' => mb_substr($mensagem, 0, 500),
        ':link' => $link !== null ? mb_substr($link, 0, 255) : null,
    ]);
}

function contarNotificacoesNaoLidas(PDO $pdo, int $usuarioId): int
{
    $consulta = $pdo->prepare(
        'SELECT COUNT(*) FROM notificacoes WHERE usuario_id = :usuario_id AND lida_em IS NULL'
    );
    $consulta->execute([':usuario_id' => $usuarioId]);
    return (int) $consulta->fetchColumn();
}

function notificarAdministradores(
    PDO $pdo,
    string $tipo,
    string $titulo,
    string $mensagem,
    ?string $link = null
): void {
    $administradores = $pdo->query(
        'SELECT id FROM usuarios WHERE administrador = 1 AND status_conta = "ativo"'
    )->fetchAll();

    foreach ($administradores as $administrador) {
        criarNotificacao($pdo, (int) $administrador['id'], $tipo, $titulo, $mensagem, $link);
    }
}
