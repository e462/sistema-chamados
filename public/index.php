<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u = exigir_login();                                    // RS02
$admin = eh_admin($u);
// RF05 — indicadores calculados no banco e filtrados pelo perfil: funcionário só conta os SEUS chamados.
$escopo   = $admin ? null : (int) $u['id'];
$cont     = contadores($escopo);
$recentes = chamados_recentes($escopo, 5);

$titulo = 'Painel';
require __DIR__ . '/../templates/header.php';
?>
<h1>Painel <?= $admin ? 'administrativo' : 'do funcionário' ?></h1>
<div class="cartoes">
<?php foreach (STATUS as $k => $rot): ?>
  <div class="cartao"><div><?= e($rot) ?></div><div class="n"><?= e((string) $cont[$k]) ?></div></div>
<?php endforeach; ?>
</div>

<section class="caixa">
  <h2><?= $admin ? 'Últimos chamados (todos os usuários)' : 'Meus últimos chamados' ?></h2>
  <table>
    <thead><tr><th>Chamado</th><?php if ($admin): ?><th>Autor</th><?php endif; ?><th>Prioridade</th><th>Status</th></tr></thead>
    <tbody>
<?php foreach ($recentes as $c): ?>
      <tr>
        <td><a href="<?= $admin ? '/admin/chamado.php' : '/chamado.php' ?>?id=<?= e((string) $c['id']) ?>"><?= e($c['titulo']) ?></a></td>
<?php if ($admin): ?><td><?= e($c['autor']) ?></td><?php endif; ?>
        <td><span class="tag <?= e($c['prioridade']) ?>"><?= e(PRIORIDADES[$c['prioridade']]) ?></span></td>
        <td><span class="tag <?= e($c['status']) ?>"><?= e(STATUS[$c['status']]) ?></span></td>
      </tr>
<?php endforeach; ?>
<?php if (!$recentes): ?>
      <tr><td colspan="<?= $admin ? 4 : 3 ?>">Nenhum chamado ainda.</td></tr>
<?php endif; ?>
    </tbody>
  </table>
  <p><a href="<?= $admin ? '/admin/chamados.php' : '/chamados.php' ?>">Ver todos</a></p>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
