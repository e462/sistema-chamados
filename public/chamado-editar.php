<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$u  = exigir_perfil('funcionario');
$id = id_da_url();
if ($id === null) {
    nao_encontrado();
}
$c = chamado_do_usuario($id, (int) $u['id']);   // IDOR: só o dono
if ($c === null) {
    nao_encontrado();
}
if ($c['status'] !== 'pendente') {              // RF04: só pendente (conferido de novo, atomicamente, no UPDATE)
    erro_http(403, 'Este chamado já está em atendimento ou resolvido e não pode mais ser editado.');
}

$dados = ['titulo' => $c['titulo'], 'descricao' => $c['descricao'], 'categoria' => $c['categoria'], 'prioridade' => $c['prioridade']];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    [$dados, $erros] = validar_chamado();
    if (!$erros) {
        $r = editar_chamado_pendente($id, (int) $u['id'], $dados);
        if ($r === 'ok') {
            flash('sucesso', 'Chamado atualizado.');
            redirecionar('/chamado.php?id=' . $id);
        }
        if ($r === 'bloqueado') {
            erro_http(403, 'Este chamado já está em atendimento ou resolvido e não pode mais ser editado.');
        }
        nao_encontrado();
    }
    http_response_code(422);
}

$titulo = 'Editar chamado #' . $id;
require __DIR__ . '/../templates/header.php';
?>
<a class="voltar" href="/chamado.php?id=<?= e((string) $id) ?>"><?= icone('voltar', 16) ?> Voltar ao chamado</a>
<?= topo_pagina('Editar chamado #' . $id, 'Você pode editar enquanto o chamado estiver pendente.') ?>
<div class="card destaque"><div class="card-corpo">
<?php $acao = '/chamado-editar.php?id=' . $id; $botao = 'Salvar alterações'; require __DIR__ . '/../templates/form-chamado.php'; ?>
</div></div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
