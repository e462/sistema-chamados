<?php
/** Cabeçalho comum. Espera $titulo (opcional). Todo valor impresso passa por e(). */
$u = null;
try {
    $u = usuario_atual();
} catch (Throwable $t) {
    $u = null;
}
$titulo = $titulo ?? 'Sistema de Chamados';
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> — Chamados</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="topo">
  <a class="marca" href="/index.php">Chamados</a>
  <nav>
<?php if ($u === null): ?>
    <a href="/login.php">Entrar</a>
    <a href="/register.php">Cadastrar</a>
<?php elseif ($u['perfil'] === 'administrador'): ?>
    <a href="/index.php">Painel</a>
    <a href="/admin/chamados.php">Todos os chamados</a>
    <a href="/admin/auditoria.php">Auditoria</a>
<?php else: ?>
    <a href="/index.php">Painel</a>
    <a href="/chamados.php">Meus chamados</a>
    <a href="/chamado-novo.php">Novo chamado</a>
<?php endif; ?>
  </nav>
<?php if ($u !== null): ?>
  <form class="sair" method="post" action="/logout.php">
    <span><?= e($u['nome']) ?> (<?= e($u['perfil']) ?>)</span>
    <?= csrf_campo() ?>
    <button type="submit">Sair</button>
  </form>
<?php endif; ?>
</header>
<main>
<?php foreach (flash_pegar() as [$tipo, $msg]): ?>
  <div class="aviso aviso-<?= e($tipo) ?>" role="alert"><?= e($msg) ?></div>
<?php endforeach; ?>
