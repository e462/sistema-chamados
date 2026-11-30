<?php
/** Linha do tempo do fluxo: Pendente → Em atendimento → Resolvido. Variável: $status (do chamado). */
$ordem = array_keys(STATUS);
$pos   = (int) array_search($status, $ordem, true);
?>
<ol class="stepper" aria-label="Andamento do chamado">
<?php foreach ($ordem as $i => $k): ?>
  <li class="<?= $i < $pos ? 'feito' : ($i === $pos ? 'atual' : '') ?>"><?= e(STATUS[$k]) ?></li>
<?php endforeach; ?>
</ol>
