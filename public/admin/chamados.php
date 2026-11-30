<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

exigir_perfil('administrador');   // RS03: funcionário recebe 403 aqui, mesmo digitando a URL

$filtros = filtros_da_url();
$pagina  = pagina_da_url();
[$linhas, $total] = listar_chamados(null, $filtros, $pagina);   // null = todos os chamados

$adminModo = true;
$base      = '/admin/chamados.php';
$verBase   = '/admin/chamado.php';
$titulo    = 'Todos os chamados';
require __DIR__ . '/../../templates/header.php';
?>
<section class="caixa">
  <h1>Todos os chamados</h1>
<?php require __DIR__ . '/../../templates/lista.php'; ?>
</section>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
