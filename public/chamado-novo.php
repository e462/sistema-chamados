<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u = exigir_perfil('funcionario');

$dados = ['titulo' => '', 'descricao' => '', 'categoria' => '', 'prioridade' => 'media'];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    [$dados, $erros] = validar_chamado();
    if (!$erros) {
        $id = criar_chamado((int) $u['id'], $dados); // user_id vem da SESSÃO, nunca do formulário
        flash('sucesso', 'Chamado aberto com status Pendente.');
        redirecionar('/chamado.php?id=' . $id);
    }
    http_response_code(422);
}

$titulo = 'Novo chamado';
require __DIR__ . '/../templates/header.php';
echo topo_pagina('Abrir chamado', 'Descreva o problema. Ele começa como Pendente e a equipe de suporte vai atender.');
?>
<div class="card destaque"><div class="card-corpo">
<?php $acao = '/chamado-novo.php'; $botao = 'Abrir chamado'; require __DIR__ . '/../templates/form-chamado.php'; ?>
</div></div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
