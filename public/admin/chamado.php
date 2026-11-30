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
<a class="voltar" href="/admin/chamados.php"><?= icone('voltar', 16) ?> Todos os chamados</a>
<?= topo_pagina('#' . $c['id'] . ' — ' . $c['titulo'], 'Aberto em ' . date('d/m/Y H:i', strtotime($c['created_at']))) ?>
<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div><?php endif; ?>

<div class="card"><div class="card-corpo">
  <?php $status = $c['status']; require __DIR__ . '/../../templates/stepper.php'; ?>
</div></div>

<div class="detalhe">
  <div>
    <div class="card">
      <div class="card-topo"><h2><?= icone('prancheta', 18) ?> Descrição do problema</h2></div>
      <div class="card-corpo"><p class="texto"><?= e($c['descricao']) ?></p></div>
    </div>

    <div class="card destaque">
      <div class="card-topo"><h2><?= icone('ferramenta', 18) ?> Atendimento</h2></div>
      <div class="card-corpo">
        <form method="post" action="/admin/chamado.php?id=<?= e((string) $c['id']) ?>" novalidate>
          <?= csrf_campo() ?>
          <label for="status">Status</label>
          <select id="status" name="status">
<?php foreach ($opcoes as $k): ?>
            <option value="<?= e($k) ?>"<?= $k === $c['status'] ? ' selected' : '' ?>><?= e(STATUS[$k]) ?></option>
<?php endforeach; ?>
          </select>
          <p class="dica">O fluxo avança um passo por vez: Pendente → Em atendimento → Resolvido.</p>
          <label for="resposta">Resposta ao funcionário</label>
          <textarea id="resposta" name="resposta" maxlength="5000" placeholder="Escreva a resposta que o funcionário vai ver no chamado."><?= e($_SERVER['REQUEST_METHOD'] === 'POST' ? campo('resposta') : (string) $c['resposta']) ?></textarea>
          <div class="acoes">
            <button class="btn" type="submit"><?= icone('check', 16) ?> Salvar atendimento</button>
            <a class="btn btn-claro" href="/admin/chamados.php">Voltar à lista</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-topo"><h2>Informações</h2></div>
      <div class="card-corpo">
        <dl class="meta">
          <div><dt>Autor</dt><dd><?= e($c['autor']) ?><br><span class="suave"><?= e($c['autor_email']) ?></span></dd></div>
          <div><dt>Status</dt><dd><?= tag_status($c['status']) ?></dd></div>
          <div><dt>Prioridade</dt><dd><?= tag_prioridade($c['prioridade']) ?></dd></div>
          <div><dt>Categoria</dt><dd><?= e(CATEGORIAS[$c['categoria']]) ?></dd></div>
          <div><dt>Última atualização</dt><dd><?= e(date('d/m/Y H:i', strtotime($c['updated_at']))) ?></dd></div>
        </dl>
      </div>
    </div>
    <div class="card perigo">
      <div class="card-topo"><h2><?= icone('alerta', 18) ?> Zona de perigo</h2></div>
      <div class="card-corpo">
        <p class="nota">Excluir apaga o chamado definitivamente, em qualquer status.</p>
        <div class="acoes"><a class="btn btn-perigo" href="/admin/excluir.php?id=<?= e((string) $c['id']) ?>"><?= icone('lixeira', 16) ?> Excluir chamado</a></div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
