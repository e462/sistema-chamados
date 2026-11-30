<?php
declare(strict_types=1);

/**
 * Registro de auditoria (desafio adicional). Nunca grava senhas nem o texto dos chamados.
 * Uma falha ao registrar NÃO derruba a operação principal (só vai para o log do servidor).
 */
function auditar(?int $usuarioId, string $acao, ?string $detalhe = null): void
{
    try {
        $st = pdo()->prepare('INSERT INTO audit_log (user_id, acao, detalhe, ip) VALUES (?, ?, ?, ?)');
        $st->execute([$usuarioId, substr($acao, 0, 50), $detalhe === null ? null : mb_substr($detalhe, 0, 255), ip_cliente()]);
    } catch (Throwable $t) {
        error_log('[chamados] falha ao auditar: ' . $t->getMessage());
    }
}
