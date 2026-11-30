<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

exigir_visitante();

$dados = ['nome' => '', 'email' => ''];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    // Atenção: $_POST['perfil'] (ou qualquer outro campo extra) é IGNORADO de propósito — RS10.
    [$dados, $erros] = validar_cadastro();
    if (!$erros) {
        if (cadastrar_funcionario($dados)) {
            flash('sucesso', 'Cadastro realizado! Entre com seu e-mail e senha.');
            redirecionar('/login.php');
        }
        $erros['email'] = 'Este e-mail já está cadastrado.';
    }
    http_response_code(422);
}

$titulo = 'Cadastro';
require __DIR__ . '/../templates/header.php';
?>
<section class="caixa estreita">
  <h1>Criar conta de funcionário</h1>
  <form method="post" action="/register.php" novalidate>
    <?= csrf_campo() ?>
    <label for="nome">Nome</label>
    <input type="text" id="nome" name="nome" value="<?= e($dados['nome']) ?>" maxlength="100" required>
<?php if (isset($erros['nome'])): ?><p class="erro-campo"><?= e($erros['nome']) ?></p><?php endif; ?>

    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" value="<?= e($dados['email']) ?>" maxlength="190" autocomplete="username" required>
<?php if (isset($erros['email'])): ?><p class="erro-campo"><?= e($erros['email']) ?></p><?php endif; ?>

    <label for="senha">Senha (mín. 8, com letra e número)</label>
    <input type="password" id="senha" name="senha" autocomplete="new-password" required>
<?php if (isset($erros['senha'])): ?><p class="erro-campo"><?= e($erros['senha']) ?></p><?php endif; ?>

    <label for="confirmacao">Confirmação da senha</label>
    <input type="password" id="confirmacao" name="confirmacao" autocomplete="new-password" required>
<?php if (isset($erros['confirmacao'])): ?><p class="erro-campo"><?= e($erros['confirmacao']) ?></p><?php endif; ?>

    <div class="acoes"><button class="btn" type="submit">Cadastrar</button>
      <a href="/login.php">Já tenho conta</a></div>
  </form>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
