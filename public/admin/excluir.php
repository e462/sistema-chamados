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
<section class="caixa estreita">
  <h1>Excluir chamado #<?= e((string) $id) ?>?</h1>
  <p><strong><?= e($c['titulo']) ?></strong> — de <?= e($c['autor']) ?></p>
  <p>Esta ação não pode ser desfeita.</p>
  <form method="post" action="/admin/excluir.php?id=<?= e((string) $id) ?>">
    <?= csrf_campo() ?>
    <div class="acoes"><button class="btn perigo" type="submit">Sim, excluir</button>
      <a href="/admin/chamado.php?id=<?= e((string) $id) ?>">Cancelar</a></div>
  </form>
</section>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
