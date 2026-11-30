<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u = exigir_login();                                    // RS02
$admin = eh_admin($u);
// RF05 — indicadores calculados no banco e filtrados pelo perfil: funcionário só conta os SEUS chamados.
$escopo   = $admin ? null : (int) $u['id'];
$cont     = contadores($escopo);
$recentes = chamados_recentes($escopo, 5);

$icones = ['pendente' => 'relogio', 'em_atendimento' => 'ferramenta', 'resolvido' => 'check'];
$primeiroNome = explode(' ', trim($u['nome']))[0];

$titulo = 'Painel';
require __DIR__ . '/../templates/header.php';
?>
<div class="hero">
  <div>
    <div class="tracinho"></div>
    <h1>Olá, <?= e($primeiroNome) ?></h1>
<?php if ($admin): ?>
    <p><?= $cont['pendente'] > 0
        ? e((string) $cont['pendente']) . ' chamado(s) aguardando atendimento.'
        : 'Nenhum chamado aguardando atendimento. Bom trabalho!' ?></p>
<?php else: ?>
    <p>Acompanhe seus chamados ou abra um novo pedido de suporte.</p>
<?php endif; ?>
  </div>
<?php if ($admin): ?>
  <a class="btn" href="/admin/chamados.php?status=pendente"><?= icone('lista', 16) ?> Ver pendentes</a>
<?php else: ?>
  <a class="btn" href="/chamado-novo.php"><?= icone('mais', 16) ?> Abrir novo chamado</a>
<?php endif; ?>
</div>

<div class="stats">
<?php foreach (STATUS as $k => $rot): ?>
  <div class="stat stat-<?= e($k) ?>">
    <div class="stat-ico"><?= icone($icones[$k], 22) ?></div>
    <div><div class="n"><?= e((string) $cont[$k]) ?></div><div class="rot"><?= e($rot) ?></div></div>
  </div>
<?php endforeach; ?>
</div>

<div class="card">
  <div class="card-topo">
    <h2><?= icone('prancheta', 18) ?> <?= $admin ? 'Últimos chamados (todos os usuários)' : 'Meus últimos chamados' ?></h2>
    <a class="btn btn-sm btn-claro" href="<?= $admin ? '/admin/chamados.php' : '/chamados.php' ?>">Ver todos</a>
  </div>
  <div class="tabela-wrap">
    <table>
      <thead><tr><th>Chamado</th><?php if ($admin): ?><th>Autor</th><?php endif; ?><th>Prioridade</th><th>Status</th></tr></thead>
      <tbody>
<?php foreach ($recentes as $c): ?>
        <tr>
          <td><a class="titulo" href="<?= $admin ? '/admin/chamado.php' : '/chamado.php' ?>?id=<?= e((string) $c['id']) ?>"><?= e($c['titulo']) ?></a></td>
<?php if ($admin): ?>          <td><?= e($c['autor']) ?></td>
<?php endif; ?>
          <td><?= tag_prioridade($c['prioridade']) ?></td>
          <td><?= tag_status($c['status']) ?></td>
        </tr>
<?php endforeach; ?>
<?php if (!$recentes): ?>
        <tr><td colspan="<?= $admin ? 4 : 3 ?>"><div class="vazio"><?= icone('prancheta', 34) ?> Nenhum chamado ainda.</div></td></tr>
<?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!$admin): ?>
<div class="card">
  <div class="card-topo"><h2><?= icone('relogio', 18) ?> Como funciona</h2></div>
  <div class="card-corpo">
    <ol class="passos">
      <li><strong>Abra o chamado</strong>Descreva o problema, a categoria e a prioridade. Ele nasce como <em>Pendente</em>.</li>
      <li><strong>Acompanhe</strong>Enquanto estiver pendente, você pode editar ou excluir. Depois, só consultar.</li>
      <li><strong>Receba a resposta</strong>Só o administrador muda o status e responde; a resposta aparece no seu chamado.</li>
    </ol>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
