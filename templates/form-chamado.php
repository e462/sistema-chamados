<?php
/** Formulário de chamado (criar/editar). Variáveis: $dados, $erros, $acao (URL do POST), $botao. */
?>
<form method="post" action="<?= e($acao) ?>" novalidate>
  <?= csrf_campo() ?>
  <label for="titulo">Título</label>
  <input type="text" id="titulo" name="titulo" value="<?= e($dados['titulo']) ?>" maxlength="150" required>
<?php if (isset($erros['titulo'])): ?><p class="erro-campo"><?= e($erros['titulo']) ?></p><?php endif; ?>

  <label for="descricao">Descrição do problema</label>
  <textarea id="descricao" name="descricao" maxlength="5000" required><?= e($dados['descricao']) ?></textarea>
<?php if (isset($erros['descricao'])): ?><p class="erro-campo"><?= e($erros['descricao']) ?></p><?php endif; ?>

  <label for="categoria">Categoria</label>
  <select id="categoria" name="categoria">
    <option value="">Selecione…</option>
<?php foreach (CATEGORIAS as $k => $rot): ?>
    <option value="<?= e($k) ?>"<?= $dados['categoria'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
<?php endforeach; ?>
  </select>
<?php if (isset($erros['categoria'])): ?><p class="erro-campo"><?= e($erros['categoria']) ?></p><?php endif; ?>

  <label for="prioridade">Prioridade</label>
  <select id="prioridade" name="prioridade">
    <option value="">Selecione…</option>
<?php foreach (PRIORIDADES as $k => $rot): ?>
    <option value="<?= e($k) ?>"<?= $dados['prioridade'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
<?php endforeach; ?>
  </select>
<?php if (isset($erros['prioridade'])): ?><p class="erro-campo"><?= e($erros['prioridade']) ?></p><?php endif; ?>

  <div class="acoes"><button class="btn" type="submit"><?= e($botao) ?></button>
    <a href="/chamados.php">Cancelar</a></div>
</form>
