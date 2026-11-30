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

$titulo = 'Chamado #' . $c['id'];
require __DIR__ . '/../templates/header.php';
?>
<section class="caixa">
  <h1>#<?= e((string) $c['id']) ?> — <?= e($c['titulo']) ?></h1>
  <p>
    <span class="tag <?= e($c['status']) ?>"><?= e(STATUS[$c['status']]) ?></span>
    <span class="tag <?= e($c['prioridade']) ?>">Prioridade: <?= e(PRIORIDADES[$c['prioridade']]) ?></span>
    <span class="tag">Categoria: <?= e(CATEGORIAS[$c['categoria']]) ?></span>
  </p>
  <p>Aberto em <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?> · última atualização <?= e(date('d/m/Y H:i', strtotime($c['updated_at']))) ?></p>
  <h2>Descrição</h2>
  <p class="texto"><?= e($c['descricao']) ?></p>
  <h2>Resposta do administrador</h2>
<?php if ($c['resposta'] !== null && $c['resposta'] !== ''): ?>
  <p class="resposta"><?= e($c['resposta']) ?></p>
<?php else: ?>
  <p>Ainda sem resposta.</p>
<?php endif; ?>

  <div class="acoes">
<?php if ($c['status'] === 'pendente'): ?>
    <a class="btn" href="/chamado-editar.php?id=<?= e((string) $c['id']) ?>">Editar</a>
    <a class="btn perigo" href="/chamado-excluir.php?id=<?= e((string) $c['id']) ?>">Excluir</a>
<?php else: ?>
    <span>Somente consulta: o chamado não está mais pendente.</span>
<?php endif; ?>
    <a href="/chamados.php">Voltar à lista</a>
  </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
