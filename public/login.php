<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

exigir_visitante();

$email = '';
$erro  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $email = mb_strtolower(campo('email'));
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    if ($email === '' || $senha === '' || mb_strlen($email) > 190 || strlen($senha) > 1024) {
        $erro = MSG_LOGIN_FALHOU;
    } else {
        $erro = tentar_login($email, $senha);
        if ($erro === null) {
            // Destino fixo: não existe parâmetro "next", então não há redirecionamento aberto.
            redirecionar('/index.php');
        }
    }
    http_response_code(401);
}

$titulo = 'Entrar';
$layout = 'auth';
require __DIR__ . '/../templates/header.php';
?>
      <h1>Entrar</h1>
      <p class="sub">Use seu e-mail e senha para acessar o sistema.</p>
<?php if ($erro): ?>
      <div class="aviso aviso-erro" role="alert"><?= icone('alerta') ?><span><?= e($erro) ?></span></div>
<?php endif; ?>
      <form method="post" action="/login.php" novalidate>
        <?= csrf_campo() ?>
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="username" placeholder="voce@empresa.test" required>
        <?= campo_senha('senha', 'senha', 'Senha', 'current-password') ?>
        <div class="acoes"><button class="btn btn-bloco" type="submit">Entrar</button></div>
      </form>
      <p class="rodape-form">Ainda não tem conta? <a href="/register.php">Cadastre-se</a></p>
<?php require __DIR__ . '/../templates/footer.php'; ?>
