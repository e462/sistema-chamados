<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u  = exigir_perfil('funcionario');
$id = id_da_url();
if ($id === null) {
    nao_encontrado();
}
// RS06 (IDOR): a consulta já filtra por user_id. Chamado de outra pessoa = mesma resposta de "não existe".
$c = chamado_do_usuario($id, (int) $u['id']);
if ($c === null) {
    nao_encontrado();
}

$pendente = $c['status'] === 'pendente';
$titulo = 'Chamado #' . $c['id'];
require __DIR__ . '/../templates/header.php';
?>
<a class="voltar" href="/chamados.php"><?= icone('voltar', 16) ?> Meus chamados</a>
<?= topo_pagina('#' . $c['id'] . ' — ' . $c['titulo'], 'Aberto em ' . date('d/m/Y H:i', strtotime($c['created_at']))) ?>

<div class="card"><div class="card-corpo">
  <?php $status = $c['status']; require __DIR__ . '/../templates/stepper.php'; ?>
</div></div>

<div class="detalhe">
  <div>
    <div class="card">
      <div class="card-topo"><h2><?= icone('prancheta', 18) ?> Descrição do problema</h2></div>
      <div class="card-corpo"><p class="texto"><?= e($c['descricao']) ?></p></div>
    </div>
    <div class="card">
      <div class="card-topo"><h2><?= icone('ferramenta', 18) ?> Resposta do administrador</h2></div>
      <div class="card-corpo">
<?php if ($c['resposta'] !== null && $c['resposta'] !== ''): ?>
        <p class="resposta"><?= e($c['resposta']) ?></p>
<?php else: ?>
        <p class="sem-resposta">Ainda sem resposta. Assim que o suporte responder, aparece aqui.</p>
<?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-topo"><h2>Informações</h2></div>
      <div class="card-corpo">
        <dl class="meta">
          <div><dt>Status</dt><dd><?= tag_status($c['status']) ?></dd></div>
          <div><dt>Prioridade</dt><dd><?= tag_prioridade($c['prioridade']) ?></dd></div>
          <div><dt>Categoria</dt><dd><?= e(CATEGORIAS[$c['categoria']]) ?></dd></div>
          <div><dt>Última atualização</dt><dd><?= e(date('d/m/Y H:i', strtotime($c['updated_at']))) ?></dd></div>
        </dl>
      </div>
    </div>
    <div class="card">
      <div class="card-topo"><h2>Ações</h2></div>
      <div class="card-corpo">
<?php if ($pendente): ?>
        <p class="nota"><?= icone('alerta', 16) ?> Enquanto estiver pendente, você pode editar ou excluir este chamado.</p>
        <div class="acoes">
          <a class="btn btn-claro" href="/chamado-editar.php?id=<?= e((string) $c['id']) ?>"><?= icone('editar', 16) ?> Editar</a>
          <a class="btn btn-perigo" href="/chamado-excluir.php?id=<?= e((string) $c['id']) ?>"><?= icone('lixeira', 16) ?> Excluir</a>
        </div>
<?php else: ?>
        <p class="nota"><?= icone('cadeado', 16) ?> Este chamado não está mais pendente: só pode ser consultado. Quem altera o status e responde é o administrador.</p>
<?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
