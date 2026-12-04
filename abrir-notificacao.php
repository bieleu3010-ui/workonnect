<?php
declare(strict_types=1);
session_start(); require_once __DIR__.'/includes/conexao.php'; require_once __DIR__.'/includes/autenticacao.php';
$usuario=usuarioAutenticado($pdo);$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if(!$id){header('Location: notificacoes.php');exit;}
$q=$pdo->prepare('SELECT link FROM notificacoes WHERE id=:id AND usuario_id=:usuario');$q->execute([':id'=>$id,':usuario'=>$usuario['id']]);$link=$q->fetchColumn();if($link===false){header('Location: notificacoes.php');exit;}$u=$pdo->prepare('UPDATE notificacoes SET lida_em=COALESCE(lida_em,CURRENT_TIMESTAMP) WHERE id=:id AND usuario_id=:usuario');$u->execute([':id'=>$id,':usuario'=>$usuario['id']]);
$link=(string)$link;if($link===''||preg_match('/^[a-z]+:/i',$link)||str_starts_with($link,'//'))$link='notificacoes.php';header('Location: '.$link);exit;
