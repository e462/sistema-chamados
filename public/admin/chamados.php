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
echo topo_pagina('Todos os chamados', 'Clique no título para atender: mudar status e responder.');
require __DIR__ . '/../../templates/lista.php';
require __DIR__ . '/../../templates/footer.php';
