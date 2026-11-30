<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

$adm = exigir_perfil('administrador');
$id  = id_da_url();
if ($id === null) {
    nao_encontrado();
}
$c = admin_chamado($id);
if ($c === null) {
    nao_encontrado();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    if (admin_excluir_chamado($id, (int) $adm['id'])) {
        flash('sucesso', 'Chamado #' . $id . ' excluído.');
        redirecionar('/admin/chamados.php');
    }
    nao_encontrado();
}

$titulo = 'Excluir chamado';
require __DIR__ . '/../../templates/header.php';
?>
<a class="voltar" href="/admin/chamado.php?id=<?= e((string) $id) ?>"><?= icone('voltar', 16) ?> Voltar ao chamado</a>
<?= topo_pagina('Excluir chamado #' . $id) ?>
<div class="card perigo">
  <div class="card-topo"><h2><?= icone('alerta', 18) ?> Confirmar exclusão</h2></div>
  <div class="card-corpo">
    <p><strong><?= e($c['titulo']) ?></strong> — de <?= e($c['autor']) ?></p>
    <p class="suave">Esta ação não pode ser desfeita. O chamado será apagado definitivamente.</p>
    <form method="post" action="/admin/excluir.php?id=<?= e((string) $id) ?>">
      <?= csrf_campo() ?>
      <div class="acoes">
        <button class="btn btn-perigo" type="submit"><?= icone('lixeira', 16) ?> Sim, excluir</button>
        <a class="btn btn-claro" href="/admin/chamado.php?id=<?= e((string) $id) ?>">Cancelar</a>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
