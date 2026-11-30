<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u  = exigir_perfil('funcionario');
$id = id_da_url();
if ($id === null) {
    nao_encontrado();
}
$c = chamado_do_usuario($id, (int) $u['id']);
if ($c === null) {
    nao_encontrado();
}
if ($c['status'] !== 'pendente') {
    erro_http(403, 'Este chamado já está em atendimento ou resolvido e não pode ser excluído.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $r = excluir_chamado_pendente($id, (int) $u['id']);
    if ($r === 'ok') {
        flash('sucesso', 'Chamado excluído.');
        redirecionar('/chamados.php');
    }
    if ($r === 'bloqueado') {
        erro_http(403, 'Este chamado já está em atendimento ou resolvido e não pode ser excluído.');
    }
    nao_encontrado();
}

$titulo = 'Excluir chamado';
require __DIR__ . '/../templates/header.php';
?>
<section class="caixa estreita">
  <h1>Excluir chamado #<?= e((string) $id) ?>?</h1>
  <p><strong><?= e($c['titulo']) ?></strong></p>
  <p>Esta ação não pode ser desfeita.</p>
  <form method="post" action="/chamado-excluir.php?id=<?= e((string) $id) ?>">
    <?= csrf_campo() ?>
    <div class="acoes"><button class="btn perigo" type="submit">Sim, excluir</button>
      <a href="/chamado.php?id=<?= e((string) $id) ?>">Cancelar</a></div>
  </form>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
