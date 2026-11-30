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
?>
<section class="caixa">
  <h1>Abrir chamado</h1>
<?php $acao = '/chamado-novo.php'; $botao = 'Abrir chamado'; require __DIR__ . '/../templates/form-chamado.php'; ?>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
