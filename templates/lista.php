<?php
/**
 * Lista de chamados com filtros e paginação (usada pelo funcionário e pelo administrador).
 * Variáveis: $linhas, $total, $pagina, $filtros, $base (caminho da página), $adminModo (bool), $verBase (página de detalhe).
 */
$totalPaginas = max(1, (int) ceil($total / POR_PAGINA));
?>
<form class="filtros" method="get" action="<?= e($base) ?>">
  <div><label for="q">Buscar</label>
    <input type="search" id="q" name="q" value="<?= e($filtros['q']) ?>" maxlength="100"
           placeholder="<?= $adminModo ? 'título, descrição ou autor' : 'título ou descrição' ?>"></div>
  <div><label for="status">Status</label>
    <select id="status" name="status"><option value="">Todos</option>
<?php foreach (STATUS as $k => $rot): ?>
      <option value="<?= e($k) ?>"<?= $filtros['status'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
<?php endforeach; ?>
    </select></div>
  <div><label for="prioridade">Prioridade</label>
    <select id="prioridade" name="prioridade"><option value="">Todas</option>
<?php foreach (PRIORIDADES as $k => $rot): ?>
      <option value="<?= e($k) ?>"<?= $filtros['prioridade'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
<?php endforeach; ?>
    </select></div>
  <div><button class="btn" type="submit">Filtrar</button></div>
</form>

<p><?= e((string) $total) ?> chamado(s) encontrado(s).</p>
<table>
  <thead><tr><th>#</th><th>Título</th><?php if ($adminModo): ?><th>Autor</th><?php endif; ?><th>Categoria</th><th>Prioridade</th><th>Status</th><th>Abertura</th></tr></thead>
  <tbody>
<?php foreach ($linhas as $c): ?>
    <tr>
      <td><?= e((string) $c['id']) ?></td>
      <td><a href="<?= e($verBase) ?>?id=<?= e((string) $c['id']) ?>"><?= e($c['titulo']) ?></a></td>
<?php if ($adminModo): ?><td><?= e($c['autor']) ?></td><?php endif; ?>
      <td><?= e(CATEGORIAS[$c['categoria']]) ?></td>
      <td><span class="tag <?= e($c['prioridade']) ?>"><?= e(PRIORIDADES[$c['prioridade']]) ?></span></td>
      <td><span class="tag <?= e($c['status']) ?>"><?= e(STATUS[$c['status']]) ?></span></td>
      <td><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
    </tr>
<?php endforeach; ?>
<?php if (!$linhas): ?>
    <tr><td colspan="<?= $adminModo ? 7 : 6 ?>">Nenhum chamado encontrado.</td></tr>
<?php endif; ?>
  </tbody>
</table>

<div class="paginacao">
<?php if ($pagina > 1): ?><a href="<?= e(url_lista($base, $filtros, $pagina - 1)) ?>">&laquo; Anterior</a><?php endif; ?>
  <span>Página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?></span>
<?php if ($pagina < $totalPaginas): ?><a href="<?= e(url_lista($base, $filtros, $pagina + 1)) ?>">Próxima &raquo;</a><?php endif; ?>
</div>
