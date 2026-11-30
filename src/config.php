<?php
declare(strict_types=1);

/**
 * Configuração: lê o arquivo .env (na raiz do projeto, fora de public/) e entrega a conexão PDO.
 * O .env nunca vai para o Git (.gitignore). Variáveis já definidas no ambiente têm prioridade.
 */

const RAIZ = __DIR__ . '/..';

function carregar_env(): void
{
    $arquivo = RAIZ . '/.env';
    if (!is_readable($arquivo)) {
        return;
    }
    foreach (file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
        $linha = trim($linha);
        if ($linha === '' || $linha[0] === '#' || !str_contains($linha, '=')) {
            continue;
        }
        [$chave, $valor] = explode('=', $linha, 2);
        $chave = trim($chave);
        $valor = trim($valor, " \t\"'");
        if (getenv($chave) === false) {
            putenv("$chave=$valor");
        }
    }
}

function env(string $chave, ?string $padrao = null): ?string
{
    $v = getenv($chave);
    return $v === false ? $padrao : $v;
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    carregar_env();
    $usuario = env('DB_USER');
    if ($usuario === null || $usuario === '') {
        throw new RuntimeException('DB_USER não definido no .env');
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env('DB_HOST', '127.0.0.1'),
        env('DB_PORT', '3306'),
        env('DB_NAME', 'chamados')
    );
    $pdo = new PDO($dsn, $usuario, env('DB_PASS', ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // erro de SQL vira exceção (nada passa em silêncio)
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,                   // prepared statements REAIS no servidor (RS04)
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,                    // rowCount() = linhas ENCONTRADAS (não só alteradas)
    ]);
    return $pdo;
}
