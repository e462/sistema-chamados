<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

exigir_perfil('administrador');

$pagina = pagina_da_url();
[$linhas, $total, $porPagina] = admin_auditoria($pagina);
$totalPaginas = max(1, (int) ceil($total / $porPagina));

$titulo = 'Auditoria';
require __DIR__ . '/../../templates/header.php';
echo topo_pagina('Registro de auditoria', 'Quem fez o quê e quando. Nenhuma senha é registrada.');
?>
<div class="card">
  <div class="tabela-wrap">
    <table>
      <thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Detalhe</th><th>IP</th></tr></thead>
      <tbody>
<?php foreach ($linhas as $l): ?>
        <tr>
          <td class="suave"><?= e(date('d/m/Y H:i:s', strtotime($l['created_at']))) ?></td>
          <td><?= e($l['usuario'] ?? '—') ?></td>
          <td><span class="tag tag-neutra"><?= e($l['acao']) ?></span></td>
          <td><?= e($l['detalhe'] ?? '') ?></td>
          <td class="suave"><?= e($l['ip'] ?? '') ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="paginacao">
    <span>Página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?></span>
    <span>
<?php if ($pagina > 1): ?><a href="?pagina=<?= e((string) ($pagina - 1)) ?>">&laquo; Anterior</a><?php endif; ?>
<?php if ($pagina > 1 && $pagina < $totalPaginas): ?> &nbsp;·&nbsp; <?php endif; ?>
<?php if ($pagina < $totalPaginas): ?><a href="?pagina=<?= e((string) ($pagina + 1)) ?>">Próxima &raquo;</a><?php endif; ?>
    </span>
  </div>
</div>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
