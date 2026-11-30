<?php
/** Formulário de chamado (criar/editar). Variáveis: $dados, $erros, $acao (URL do POST), $botao. */
$cls = fn(string $campo): string => isset($erros[$campo]) ? ' class="invalido"' : '';
?>
<form method="post" action="<?= e($acao) ?>" novalidate>
  <?= csrf_campo() ?>
  <label for="titulo">Título</label>
  <input type="text" id="titulo" name="titulo" value="<?= e($dados['titulo']) ?>" maxlength="150" placeholder="Ex.: Impressora do 2º andar não responde"<?= $cls('titulo') ?> required>
<?php if (isset($erros['titulo'])): ?><p class="erro-campo"><?= e($erros['titulo']) ?></p><?php endif; ?>

  <div class="grade-2">
    <div>
      <label for="categoria">Categoria</label>
      <select id="categoria" name="categoria"<?= $cls('categoria') ?>>
        <option value="">Selecione…</option>
<?php foreach (CATEGORIAS as $k => $rot): ?>
        <option value="<?= e($k) ?>"<?= $dados['categoria'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
<?php endforeach; ?>
      </select>
<?php if (isset($erros['categoria'])): ?><p class="erro-campo"><?= e($erros['categoria']) ?></p><?php endif; ?>
    </div>
    <div>
      <label for="prioridade">Prioridade</label>
      <select id="prioridade" name="prioridade"<?= $cls('prioridade') ?>>
        <option value="">Selecione…</option>
<?php foreach (PRIORIDADES as $k => $rot): ?>
        <option value="<?= e($k) ?>"<?= $dados['prioridade'] === $k ? ' selected' : '' ?>><?= e($rot) ?></option>
<?php endforeach; ?>
      </select>
<?php if (isset($erros['prioridade'])): ?><p class="erro-campo"><?= e($erros['prioridade']) ?></p><?php endif; ?>
    </div>
  </div>

  <label for="descricao">Descrição do problema</label>
  <textarea id="descricao" name="descricao" maxlength="5000" placeholder="Conte o que está acontecendo, desde quando e o que já tentou."<?= $cls('descricao') ?> required><?= e($dados['descricao']) ?></textarea>
<?php if (isset($erros['descricao'])): ?><p class="erro-campo"><?= e($erros['descricao']) ?></p><?php endif; ?>
  <p class="dica">De 10 a 5000 caracteres.</p>

  <div class="acoes">
    <button class="btn" type="submit"><?= icone('check', 16) ?> <?= e($botao) ?></button>
    <a class="btn btn-claro" href="/chamados.php">Cancelar</a>
  </div>
</form>
