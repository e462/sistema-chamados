<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u = exigir_perfil('funcionario');   // RS03: administrador usa /admin/chamados.php

$filtros = filtros_da_url();
$pagina  = pagina_da_url();
[$linhas, $total] = listar_chamados((int) $u['id'], $filtros, $pagina); // só os chamados DESTE usuário

$adminModo = false;
$base      = '/chamados.php';
$verBase   = '/chamado.php';
$titulo    = 'Meus chamados';
require __DIR__ . '/../templates/header.php';
?>
<section class="caixa">
  <h1>Meus chamados</h1>
  <p><a class="btn" href="/chamado-novo.php">Abrir novo chamado</a></p>
<?php require __DIR__ . '/../templates/lista.php'; ?>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
