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
require __DIR__ . '/../templates/header.php';
?>
<section class="caixa estreita">
  <h1>Entrar</h1>
<?php if ($erro): ?>
  <div class="aviso aviso-erro" role="alert"><?= e($erro) ?></div>
<?php endif; ?>
  <form method="post" action="/login.php" novalidate>
    <?= csrf_campo() ?>
    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="username" required>
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" autocomplete="current-password" required>
    <div class="acoes"><button class="btn" type="submit">Entrar</button>
      <a href="/register.php">Criar conta</a></div>
  </form>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
