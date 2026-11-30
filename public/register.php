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

$cls = fn(string $c): string => isset($erros[$c]) ? ' class="invalido"' : '';
$titulo = 'Cadastro';
$layout = 'auth';
require __DIR__ . '/../templates/header.php';
?>
      <h1>Criar conta</h1>
      <p class="sub">Cadastro de funcionário. Leva menos de um minuto.</p>
      <form method="post" action="/register.php" novalidate>
        <?= csrf_campo() ?>
        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" value="<?= e($dados['nome']) ?>" maxlength="100" placeholder="Seu nome completo"<?= $cls('nome') ?> required>
<?php if (isset($erros['nome'])): ?><p class="erro-campo"><?= e($erros['nome']) ?></p><?php endif; ?>

        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($dados['email']) ?>" maxlength="190" autocomplete="username" placeholder="voce@empresa.test"<?= $cls('email') ?> required>
<?php if (isset($erros['email'])): ?><p class="erro-campo"><?= e($erros['email']) ?></p><?php endif; ?>

        <?= campo_senha('senha', 'senha', 'Senha (mín. 8, com letra e número)', 'new-password', $erros['senha'] ?? null) ?>
        <?= campo_senha('confirmacao', 'confirmacao', 'Confirmação da senha', 'new-password', $erros['confirmacao'] ?? null) ?>

        <div class="acoes"><button class="btn btn-bloco" type="submit">Criar conta</button></div>
      </form>
      <p class="rodape-form">Já tem conta? <a href="/login.php">Entrar</a></p>
<?php require __DIR__ . '/../templates/footer.php'; ?>
