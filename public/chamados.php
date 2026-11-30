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
echo topo_pagina('Meus chamados', 'Edite ou exclua enquanto estiver pendente. Depois que o atendimento começa, só consulta.',
    '<a class="btn" href="/chamado-novo.php">' . icone('mais', 16) . ' Novo chamado</a>');
require __DIR__ . '/../templates/lista.php';
require __DIR__ . '/../templates/footer.php';
