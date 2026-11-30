<?php
/**
 * Cabeçalho comum. Variáveis que a página pode definir antes de incluir:
 *   $titulo  título da aba
 *   $layout  'app' (menu lateral, para quem está logado), 'auth' (login/cadastro) ou 'simples' (erros)
 * Todo valor impresso passa por e().
 */
$u = null;
try {
    $u = usuario_atual();
} catch (Throwable $t) {
    $u = null;
}
$titulo = $titulo ?? 'Sistema de Chamados';
$layout = $layout ?? ($u !== null ? 'app' : 'simples');
$rota   = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
$ativo  = fn(array $rotas): string => in_array($rota, $rotas, true) ? ' class="ativo"' : '';
$admin  = $u !== null && $u['perfil'] === 'administrador';

$mostrarFlash = function (): void {
    foreach (flash_pegar() as [$tipo, $msg]) {
        $ic = $tipo === 'sucesso' ? 'check' : 'alerta';
        echo '<div class="aviso aviso-' . e($tipo) . '" role="alert">' . icone($ic) . '<span>' . e($msg) . '</span></div>';
    }
};
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> — Chamados</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/style.css">
  <script src="/js/app.js" defer></script>
</head>
<body>
<?php if ($layout === 'app' && $u !== null): ?>
<div class="app">
  <aside class="lateral">
    <a class="marca" href="/index.php">
      <span class="logo"><?= icone('prancheta', 20) ?></span>
      <span><strong>Chamados</strong><small>Suporte técnico</small></span>
    </a>
    <nav class="menu" aria-label="Menu principal">
      <div class="menu-titulo">Geral</div>
      <a href="/index.php"<?= $ativo(['/index.php']) ?>><?= icone('painel') ?> Painel</a>
<?php if ($admin): ?>
      <div class="menu-titulo">Atendimento</div>
      <a href="/admin/chamados.php"<?= $ativo(['/admin/chamados.php', '/admin/chamado.php', '/admin/excluir.php']) ?>><?= icone('lista') ?> Todos os chamados</a>
      <div class="menu-titulo">Administração</div>
      <a href="/admin/auditoria.php"<?= $ativo(['/admin/auditoria.php']) ?>><?= icone('escudo') ?> Auditoria</a>
<?php else: ?>
      <div class="menu-titulo">Chamados</div>
      <a href="/chamados.php"<?= $ativo(['/chamados.php', '/chamado.php', '/chamado-editar.php', '/chamado-excluir.php']) ?>><?= icone('lista') ?> Meus chamados</a>
      <a href="/chamado-novo.php"<?= $ativo(['/chamado-novo.php']) ?>><?= icone('mais') ?> Novo chamado</a>
<?php endif; ?>
    </nav>
    <div class="usuario-card">
      <div class="usuario">
        <span class="avatar"><?= e(iniciais($u['nome'])) ?></span>
        <span><strong><?= e($u['nome']) ?></strong><small><?= $admin ? 'Administrador' : 'Funcionário' ?></small></span>
      </div>
      <form class="sair" method="post" action="/logout.php">
        <?= csrf_campo() ?>
        <button type="submit"><?= icone('sair', 16) ?> Sair</button>
      </form>
    </div>
  </aside>
  <div class="principal">
    <main class="conteudo">
<?php $mostrarFlash(); ?>
<?php elseif ($layout === 'auth'): ?>
<div class="auth">
  <aside class="auth-marca">
    <a class="marca" href="/login.php">
      <span class="logo"><?= icone('prancheta', 20) ?></span>
      <span><strong>Chamados</strong><small>Suporte técnico</small></span>
    </a>
    <div>
      <h2>Seu suporte, <em>sem bagunça</em>.</h2>
      <div class="tracinho"></div>
      <p>Abra chamados, acompanhe o atendimento e receba a resposta da equipe em um só lugar.</p>
    </div>
    <ul class="auth-lista">
      <li><?= icone('prancheta') ?> Abra e acompanhe seus chamados</li>
      <li><?= icone('relogio') ?> Veja o status em tempo real</li>
      <li><?= icone('cadeado') ?> Cada pessoa vê só o que é seu</li>
    </ul>
  </aside>
  <main class="auth-painel">
    <div class="auth-caixa">
<?php $mostrarFlash(); ?>
<?php else: ?>
<div class="simples">
  <header class="simples-topo">
    <a class="marca" href="/index.php">
      <span class="logo"><?= icone('prancheta', 20) ?></span>
      <span><strong>Chamados</strong><small>Suporte técnico</small></span>
    </a>
  </header>
  <main class="simples-conteudo">
<?php $mostrarFlash(); ?>
<?php endif; ?>
