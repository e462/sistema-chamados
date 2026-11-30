<?php
/**
 * Lista de chamados com filtros, ações por linha e paginação (funcionário e administrador).
 * Variáveis: $linhas, $total, $pagina, $filtros, $base (caminho da página), $adminModo (bool), $verBase (detalhe).
 * Cada linha tem UM link para o detalhe (o título). Os botões Editar/Excluir só aparecem em chamados pendentes
 * (e só para o funcionário); o servidor confere de novo — o botão é conveniência, não segurança.
 */
$totalPaginas = max(1, (int) ceil($total / POR_PAGINA));
$temFiltro    = $filtros['q'] !== '' || $filtros['status'] !== '' || $filtros['prioridade'] !== '';
?>
<div class="card">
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
    <div><button class="btn btn-escuro" type="submit"><?= icone('busca', 16) ?> Filtrar</button></div>
  </form>

  <div class="tabela-wrap">
    <table>
      <thead><tr>
        <th>#</th><th>Chamado</th><?php if ($adminModo): ?><th>Autor</th><?php endif; ?>
        <th>Categoria</th><th>Prioridade</th><th>Status</th><th>Abertura</th><th></th>
      </tr></thead>
      <tbody>
<?php foreach ($linhas as $c): ?>
        <tr>
          <td class="id"><?= e((string) $c['id']) ?></td>
          <td><a class="titulo" href="<?= e($verBase) ?>?id=<?= e((string) $c['id']) ?>"><?= e($c['titulo']) ?></a></td>
<?php if ($adminModo): ?>          <td><?= e($c['autor']) ?></td>
<?php endif; ?>
          <td><span class="tag tag-neutra"><?= e(CATEGORIAS[$c['categoria']]) ?></span></td>
          <td><?= tag_prioridade($c['prioridade']) ?></td>
          <td><?= tag_status($c['status']) ?></td>
          <td class="suave"><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
          <td>
            <div class="acoes-linha">
<?php if ($adminModo): ?>
              <a class="btn btn-sm btn-perigo" href="/admin/excluir.php?id=<?= e((string) $c['id']) ?>"><?= icone('lixeira', 15) ?> Excluir</a>
<?php elseif ($c['status'] === 'pendente'): ?>
              <a class="btn btn-sm btn-claro" href="/chamado-editar.php?id=<?= e((string) $c['id']) ?>"><?= icone('editar', 15) ?> Editar</a>
              <a class="btn btn-sm btn-perigo" href="/chamado-excluir.php?id=<?= e((string) $c['id']) ?>"><?= icone('lixeira', 15) ?> Excluir</a>
<?php else: ?>
              <span class="tag tag-neutra" title="Só chamados pendentes podem ser editados ou excluídos">somente consulta</span>
<?php endif; ?>
            </div>
          </td>
        </tr>
<?php endforeach; ?>
<?php if (!$linhas): ?>
        <tr><td colspan="<?= $adminModo ? 8 : 7 ?>"><div class="vazio"><?= icone('prancheta', 34) ?>
          <?= $temFiltro ? 'Nenhum chamado encontrado com esses filtros.' : 'Nenhum chamado por aqui ainda.' ?></div></td></tr>
<?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="paginacao">
    <span><?= e((string) $total) ?> chamado(s) encontrado(s) · página <?= e((string) $pagina) ?> de <?= e((string) $totalPaginas) ?></span>
    <span>
<?php if ($pagina > 1): ?><a href="<?= e(url_lista($base, $filtros, $pagina - 1)) ?>">&laquo; Anterior</a><?php endif; ?>
<?php if ($pagina > 1 && $pagina < $totalPaginas): ?> &nbsp;·&nbsp; <?php endif; ?>
<?php if ($pagina < $totalPaginas): ?><a href="<?= e(url_lista($base, $filtros, $pagina + 1)) ?>">Próxima &raquo;</a><?php endif; ?>
    </span>
  </div>
</div>
