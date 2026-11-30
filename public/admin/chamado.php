<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

$adm = exigir_perfil('administrador');
$id  = id_da_url();
if ($id === null) {
    nao_encontrado();
}

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $status   = campo('status');
    $resposta = campo('resposta');
    $erro = admin_atualizar_chamado($id, (int) $adm['id'], $status, $resposta);
    if ($erro === null) {
        flash('sucesso', 'Chamado atualizado.');
        redirecionar('/admin/chamado.php?id=' . $id);
    }
    http_response_code(422);
}

$c = admin_chamado($id);
if ($c === null) {
    nao_encontrado();
}
// Só oferece o status atual e o próximo passo do fluxo (o servidor valida de novo de qualquer forma).
$opcoes = [$c['status']];
if (isset(PROXIMO_STATUS[$c['status']])) {
    $opcoes[] = PROXIMO_STATUS[$c['status']];
}

$titulo = 'Chamado #' . $c['id'];
require __DIR__ . '/../../templates/header.php';
?>
<section class="caixa">
  <h1>#<?= e((string) $c['id']) ?> — <?= e($c['titulo']) ?></h1>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <p>
    <span class="tag <?= e($c['status']) ?>"><?= e(STATUS[$c['status']]) ?></span>
    <span class="tag <?= e($c['prioridade']) ?>">Prioridade: <?= e(PRIORIDADES[$c['prioridade']]) ?></span>
    <span class="tag">Categoria: <?= e(CATEGORIAS[$c['categoria']]) ?></span>
  </p>
  <p>Autor: <strong><?= e($c['autor']) ?></strong> (<?= e($c['autor_email']) ?>) · aberto em <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></p>
  <h2>Descrição</h2>
  <p class="texto"><?= e($c['descricao']) ?></p>

  <h2>Atendimento</h2>
  <form method="post" action="/admin/chamado.php?id=<?= e((string) $c['id']) ?>" novalidate>
    <?= csrf_campo() ?>
    <label for="status">Status</label>
    <select id="status" name="status">
<?php foreach ($opcoes as $k): ?>
      <option value="<?= e($k) ?>"<?= $k === $c['status'] ? ' selected' : '' ?>><?= e(STATUS[$k]) ?></option>
<?php endforeach; ?>
    </select>
    <label for="resposta">Resposta ao funcionário</label>
    <textarea id="resposta" name="resposta" maxlength="5000"><?= e($_SERVER['REQUEST_METHOD'] === 'POST' ? campo('resposta') : (string) $c['resposta']) ?></textarea>
    <div class="acoes">
      <button class="btn" type="submit">Salvar</button>
      <a class="btn perigo" href="/admin/excluir.php?id=<?= e((string) $c['id']) ?>">Excluir chamado</a>
      <a href="/admin/chamados.php">Voltar à lista</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
