<?php
declare(strict_types=1);

/**
 * Autenticação (quem é você?) e autorização (o que você pode fazer?).
 * É AQUI que ficam as verificações de perfil — as páginas só chamam estas funções.
 */

const LOGIN_MAX_TENTATIVAS = 5;   // falhas seguidas até bloquear a conta
const LOGIN_BLOQUEIO_MIN   = 5;   // minutos de bloqueio
// Hash válido de uma senha qualquer: usado para gastar o mesmo tempo quando o e-mail não existe.
const HASH_FALSO = '$2y$10$AB8mkosJQjnvLNWjLTEI4u6iDpMBVkDotgEBzQyKxwMoJuysI7/JS';

const MSG_LOGIN_FALHOU = 'E-mail ou senha inválidos (ou conta temporariamente bloqueada).';

/**
 * Usuário autenticado desta requisição, ou null.
 * Na sessão fica SÓ o id. Nome e perfil são lidos do banco a cada requisição: se o perfil mudar
 * no banco, vale na hora, e nada que o cliente envie define o perfil.
 */
function usuario_atual(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $uid = $_SESSION['uid'] ?? null;
    if (!is_int($uid)) {
        return $cache = null;
    }
    $st = pdo()->prepare('SELECT id, nome, email, perfil FROM users WHERE id = ?');
    $st->execute([$uid]);
    $u = $st->fetch();
    if (!$u) { // usuário deixou de existir: sessão inválida
        $_SESSION = [];
        return $cache = null;
    }
    return $cache = $u;
}

/** RS02 — página privada: sem sessão válida, volta para o login. */
function exigir_login(): array
{
    $u = usuario_atual();
    if ($u === null) {
        redirecionar('/login.php');
    }
    return $u;
}

/** RS03 — autorização por perfil, no servidor. Perfil errado → 403 (e fica registrado). */
function exigir_perfil(string $perfil): array
{
    $u = exigir_login();
    if ($u['perfil'] !== $perfil) {
        auditar((int) $u['id'], 'acesso_negado', ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . ($_SERVER['SCRIPT_NAME'] ?? ''));
        erro_http(403, 'Você não tem permissão para acessar esta página.');
    }
    return $u;
}

function eh_admin(?array $u): bool
{
    return $u !== null && $u['perfil'] === 'administrador';
}

/** Redireciona quem já está logado (login/cadastro não fazem sentido para ele). */
function exigir_visitante(): void
{
    if (usuario_atual() !== null) {
        redirecionar('/index.php');
    }
}

// ---------------------------------------------------------------- login
/**
 * RF02. Retorna null se autenticou, ou a mensagem de erro (sempre a mesma, para não revelar
 * se o e-mail existe). Bloqueio temporário após LOGIN_MAX_TENTATIVAS falhas.
 */
function tentar_login(string $email, string $senha): ?string
{
    $email = mb_strtolower($email);
    $st = pdo()->prepare('SELECT id, password_hash, (locked_until IS NOT NULL AND locked_until > NOW()) AS bloqueado FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u) {
        password_verify($senha, HASH_FALSO); // mesmo custo de tempo de um e-mail existente
        auditar(null, 'login_falhou', 'e-mail desconhecido');
        return MSG_LOGIN_FALHOU;
    }
    if ((int) $u['bloqueado'] === 1) {
        // Achado da auditoria: sem esta linha a conta bloqueada respondia em ~2 ms contra ~60 ms das demais,
        // e a diferença de tempo revelava quais e-mails existem e estão bloqueados.
        password_verify($senha, HASH_FALSO);
        auditar((int) $u['id'], 'login_bloqueado', 'tentativa durante o bloqueio');
        return MSG_LOGIN_FALHOU;
    }
    if (!password_verify($senha, $u['password_hash'])) { // RS01
        // locked_until vem ANTES de failed_attempts (o MySQL/MariaDB avalia da esquerda para a direita).
        $pdo = pdo();
        $up = $pdo->prepare(
            'UPDATE users
                SET locked_until    = IF(failed_attempts + 1 >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), locked_until),
                    failed_attempts = IF(failed_attempts + 1 >= ?, 0, failed_attempts + 1)
              WHERE id = ?'
        );
        $up->execute([LOGIN_MAX_TENTATIVAS, LOGIN_BLOQUEIO_MIN, LOGIN_MAX_TENTATIVAS, $u['id']]);
        auditar((int) $u['id'], 'login_falhou', 'senha incorreta');
        return MSG_LOGIN_FALHOU;
    }

    // Senha correta. Se o custo do hash mudou no PHP, atualiza o hash gravado.
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
             ->execute([password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
    }
    pdo()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$u['id']]);

    // RS08 — novo ID de sessão no login (impede fixação de sessão) e novo token CSRF.
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['uid']           = (int) $u['id'];
    $_SESSION['ultimo_acesso'] = time();
    $_SESSION['csrf']          = bin2hex(random_bytes(32));
    auditar((int) $u['id'], 'login', null);
    return null;
}

/** RS08 — logout: limpa os dados, apaga o cookie e destrói a sessão no servidor (o ID antigo deixa de valer). */
function encerrar_sessao(): void
{
    $uid = $_SESSION['uid'] ?? null;
    if (is_int($uid)) {
        auditar($uid, 'logout', null);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

// ---------------------------------------------------------------- cadastro
/** Valida os dados do cadastro público. Retorna [dados, erros]. NÃO lê nenhum campo "perfil". */
function validar_cadastro(): array
{
    $nome  = campo('nome');
    $email = mb_strtolower(campo('email'));
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $conf  = is_string($_POST['confirmacao'] ?? null) ? $_POST['confirmacao'] : '';
    $erros = [];

    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
        $erros['nome'] = 'Informe o nome (2 a 100 caracteres).';
    }
    if ($email === '' || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'Informe um e-mail válido (até 190 caracteres).';
    }
    if (strlen($senha) < 8) {
        $erros['senha'] = 'A senha deve ter pelo menos 8 caracteres.';
    } elseif (strlen($senha) > 72) { // bcrypt ignora o que passa de 72 bytes: melhor recusar do que truncar em silêncio
        $erros['senha'] = 'A senha pode ter no máximo 72 bytes.';
    } elseif (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/[0-9]/', $senha)) {
        $erros['senha'] = 'A senha deve ter pelo menos uma letra e um número.';
    }
    if (!isset($erros['senha']) && !hash_equals($senha, $conf)) {
        $erros['confirmacao'] = 'A confirmação não confere com a senha.';
    }
    return [['nome' => $nome, 'email' => $email, 'senha' => $senha], $erros];
}

/**
 * RF01 / RS10 — cria o funcionário. O perfil é uma constante no SQL: nada que venha do cliente
 * (campo escondido, JSON, parâmetro extra) consegue virar administrador por aqui.
 * Retorna false se o e-mail já existe (UNIQUE no banco, erro 1062).
 */
function cadastrar_funcionario(array $d): bool
{
    try {
        pdo()->prepare("INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, 'funcionario')")
             ->execute([$d['nome'], $d['email'], password_hash($d['senha'], PASSWORD_DEFAULT)]);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            return false;
        }
        throw $ex;
    }
    auditar((int) pdo()->lastInsertId(), 'cadastro', null);
    return true;
}
