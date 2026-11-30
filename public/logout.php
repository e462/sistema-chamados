<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

// Logout é POST + token CSRF: um link/imagem em outro site não consegue deslogar o usuário.
exigir_metodo('POST');
csrf_validar();
encerrar_sessao();

// A sessão foi destruída; abre uma nova (anônima) só para exibir a mensagem.
iniciar_sessao();
flash('sucesso', 'Você saiu do sistema.');
redirecionar('/login.php');
