<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

exigir_perfil('administrador');

$pagina = pagina_da_url();
[$linhas, $total, $porPagina] = admin_auditoria($pagina);
$totalPaginas = max(1, (int) ceil($total / $porPagina));

$titulo = 'Auditoria';
require __DIR__ . '/../../templates/header.php';
?>
<section class="caixa">
  <h1>Registro de auditoria</h1>
  <table>
    <thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Detalhe</th><th>IP</th></tr></thead>
    <tbody>
<?php foreach ($linhas as $l): ?>
      <tr>
        <td><?= e(date('d/m/Y H:i:s', strtotime($l['created_at']))) ?></td>
        <td><?= e($l['usuario'] ?? '—') ?></td>
        <td><?= e($l['acao']) ?></td>
        <td><?= e($l['detalhe'] ?? '') ?></td>
        <td><?= e($l['ip'] ?? '') ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  <div class="paginacao">
<?php if ($pagina > 1): ?><a href="?pagina=<?= e((string) ($pagina - 1)) ?>">&laquo; Anterior</a><?php endif; ?>
    <span>Página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?></span>
<?php if ($pagina < $totalPaginas): ?><a href="?pagina=<?= e((string) ($pagina + 1)) ?>">Próxima &raquo;</a><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
