<?php
declare(strict_types=1);

/** Incluído no início de TODA página pública: carrega os módulos, aplica cabeçalhos e inicia a sessão. */
require __DIR__ . '/config.php';
require __DIR__ . '/seguranca.php';
require __DIR__ . '/auditoria.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/chamados.php';
require __DIR__ . '/visual.php';

iniciar_aplicacao();
