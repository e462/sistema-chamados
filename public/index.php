<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u = exigir_login();
$titulo = 'Painel';
require __DIR__ . '/../templates/header.php';
?>
<section class="caixa"><h1>Olá, <?= e($u['nome']) ?></h1><p>Painel em construção.</p></section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
