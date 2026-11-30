<?php
declare(strict_types=1);

/**
 * Utilidades de segurança: sessão, cabeçalhos HTTP, escape de saída (XSS), CSRF, mensagens, erros.
 */

const SESSAO_INATIVIDADE_PADRAO = 1800; // 30 min sem atividade encerram a sessão

function iniciar_aplicacao(): void
{
    set_exception_handler(function (Throwable $t): void {
        error_log('[chamados] ' . get_class($t) . ': ' . $t->getMessage() . ' em ' . $t->getFile() . ':' . $t->getLine());
        if (!headers_sent()) {
            http_response_code(500);
        }
        // Página simples e SEM acessar o banco (o próprio banco pode ser a causa do erro).
        echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Erro</title>'
           . '<link rel="stylesheet" href="/css/style.css"><div class="simples"><main class="simples-conteudo"><section class="card card-corpo">'
           . '<h1>Erro interno</h1><p>Não foi possível concluir a operação. Tente novamente mais tarde.</p></section></main></div></html>';
    });

    cabecalhos_seguranca();
    iniciar_sessao();
}

function cabecalhos_seguranca(): void
{
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'; "
         . "base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    // Páginas privadas não devem ficar no cache: depois do logout, o botão "voltar" não mostra dados.
    header('Cache-Control: no-store, max-age=0');
    header('Pragma: no-cache');
    header_remove('X-Powered-By');
}

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');      // PHP recusa IDs de sessão que ele mesmo não gerou (fixação)
    ini_set('session.use_only_cookies', '1');     // ID nunca vai na URL
    ini_set('session.use_trans_sid', '0');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    // O coletor de lixo do PHP apaga sessões paradas por gc_maxlifetime (padrão 24 min): alinhado ao limite de inatividade.
    $limite = (int) (env('SESSAO_INATIVIDADE', (string) SESSAO_INATIVIDADE_PADRAO));
    ini_set('session.gc_maxlifetime', (string) max($limite, 60));
    session_name('CHAMADOSID');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie some ao fechar o navegador
        'path'     => '/',
        'secure'   => $https,     // em HTTPS o cookie só trafega criptografado
        'httponly' => true,       // JavaScript não lê o cookie
        'samesite' => 'Lax',      // não é enviado em POST vindo de outro site (reforça o CSRF)
    ]);
    session_start();

    // Expiração por inatividade (desafio adicional).
    if (isset($_SESSION['uid'])) {
        $agora = time();
        if ($agora - (int) ($_SESSION['ultimo_acesso'] ?? 0) > $limite) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('aviso', 'Sua sessão expirou por inatividade. Entre novamente.');
        } else {
            $_SESSION['ultimo_acesso'] = $agora;
        }
    }
}

/** Escape de saída HTML (RS05). TODA variável impressa em HTML passa por aqui. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino, true, 303); // 303: depois de um POST o navegador volta com GET
    exit;
}

function ip_cliente(): string
{
    // Só REMOTE_ADDR: cabeçalhos como X-Forwarded-For são forjáveis pelo cliente.
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

// ---------------------------------------------------------------- mensagens (flash)
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = [$tipo, $mensagem];
}

function flash_pegar(): array
{
    $m = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $m;
}

// ---------------------------------------------------------------- CSRF (RS07)
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Chame no começo de TODO tratamento de POST. Token ausente/errado → 403 e nada é alterado. */
function csrf_validar(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || $enviado === '' || !hash_equals(csrf_token(), $enviado)) {
        erro_http(403, 'Requisição recusada: token de segurança inválido ou ausente. Recarregue a página e tente de novo.');
    }
}

function exigir_metodo(string $metodo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $metodo) {
        header('Allow: ' . $metodo);
        erro_http(405, 'Método não permitido.');
    }
}

// ---------------------------------------------------------------- entrada
/** Lê um campo de texto de $_POST como string aparada (array ou ausente vira ''). */
function campo(string $nome): string
{
    $v = $_POST[$nome] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** ID vindo da URL: só inteiro positivo de até 10 dígitos que caiba em INT UNSIGNED; senão null. */
function id_da_url(string $nome = 'id'): ?int
{
    $v = $_GET[$nome] ?? null;
    if (!is_string($v) || !preg_match('/^[1-9][0-9]{0,9}$/', $v)) {
        return null;
    }
    $n = (int) $v;
    return $n <= 4294967295 ? $n : null;
}

function pagina_da_url(): int
{
    $v = $_GET['pagina'] ?? '1';
    return (is_string($v) && preg_match('/^[1-9][0-9]{0,5}$/', $v)) ? (int) $v : 1;
}

// ---------------------------------------------------------------- erros HTTP
function erro_http(int $codigo, string $mensagem): never
{
    http_response_code($codigo);
    $titulo = match ($codigo) {
        403 => 'Acesso negado',
        404 => 'Não encontrado',
        405 => 'Método não permitido',
        default => 'Erro',
    };
    $titulo = $titulo . ' (' . $codigo . ')';
    require __DIR__ . '/../templates/header.php';
    echo '<section class="card card-corpo destaque"><div class="erro-codigo">Erro ' . e((string) $codigo) . '</div>'
       . '<h1>' . e($titulo) . '</h1><p class="suave">' . e($mensagem) . '</p>'
       . '<div class="acoes"><a class="btn" href="/index.php">Voltar ao início</a></div></section>';
    require __DIR__ . '/../templates/footer.php';
    exit;
}

function nao_encontrado(): never
{
    erro_http(404, 'Chamado não encontrado.');
}
