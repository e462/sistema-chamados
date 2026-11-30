<?php
declare(strict_types=1);

/**
 * Regras de negócio e SQL dos chamados.
 *
 * Princípio: a PERMISSÃO está dentro da consulta SQL.
 *  - Funcionário: toda consulta leva "AND user_id = ?" (RS06 — IDOR) e, para editar/excluir, "AND status = 'pendente'" (RF04).
 *  - Administrador: funções com prefixo admin_ (só chamadas por páginas protegidas por exigir_perfil('administrador')).
 * Todas as consultas usam prepared statements (RS04).
 */

const CATEGORIAS = ['hardware' => 'Hardware', 'software' => 'Software', 'rede' => 'Rede', 'outros' => 'Outros'];
const PRIORIDADES = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'];
const STATUS = ['pendente' => 'Pendente', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'];
/** Fluxo único permitido (RF04): pendente → em_atendimento → resolvido. */
const PROXIMO_STATUS = ['pendente' => 'em_atendimento', 'em_atendimento' => 'resolvido'];
const POR_PAGINA = 10;

// ---------------------------------------------------------------- validação (RS09)
/** Valida o formulário de chamado. Retorna [dados, erros]. Status NÃO é lido do cliente. */
function validar_chamado(): array
{
    $d = [
        'titulo'     => campo('titulo'),
        'descricao'  => campo('descricao'),
        'categoria'  => campo('categoria'),
        'prioridade' => campo('prioridade'),
    ];
    $erros = [];
    $t = mb_strlen($d['titulo']);
    if ($t < 3 || $t > 150) {
        $erros['titulo'] = 'O título deve ter de 3 a 150 caracteres.';
    }
    $n = mb_strlen($d['descricao']);
    if ($n < 10 || $n > 5000) {
        $erros['descricao'] = 'A descrição deve ter de 10 a 5000 caracteres.';
    }
    if (!array_key_exists($d['categoria'], CATEGORIAS)) {
        $erros['categoria'] = 'Escolha uma categoria válida.';
    }
    if (!array_key_exists($d['prioridade'], PRIORIDADES)) {
        $erros['prioridade'] = 'Escolha uma prioridade válida.';
    }
    return [$d, $erros];
}

// ---------------------------------------------------------------- filtros / listagem (busca + paginação)
function filtros_da_url(): array
{
    $pega = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
    $status = $pega('status');
    $prio   = $pega('prioridade');
    return [
        'status'     => array_key_exists($status, STATUS) ? $status : '',
        'prioridade' => array_key_exists($prio, PRIORIDADES) ? $prio : '',
        'q'          => mb_substr($pega('q'), 0, 100),
    ];
}

/** Escapa % _ e ! para uso literal dentro de LIKE ... ESCAPE '!'. */
function like_literal(string $s): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s) . '%';
}

/**
 * Lista chamados. $usuarioId = id do funcionário (só os dele) ou null (administrador: todos).
 * Retorna [linhas, total].
 */
function listar_chamados(?int $usuarioId, array $f, int $pagina): array
{
    $where = [];
    $par   = [];
    if ($usuarioId !== null) {
        $where[] = 't.user_id = ?';
        $par[]   = $usuarioId;
    }
    if ($f['status'] !== '') {
        $where[] = 't.status = ?';
        $par[]   = $f['status'];
    }
    if ($f['prioridade'] !== '') {
        $where[] = 't.prioridade = ?';
        $par[]   = $f['prioridade'];
    }
    if ($f['q'] !== '') {
        $like = like_literal($f['q']);
        if ($usuarioId === null) {
            $where[] = "(t.titulo LIKE ? ESCAPE '!' OR t.descricao LIKE ? ESCAPE '!' OR u.nome LIKE ? ESCAPE '!')";
            array_push($par, $like, $like, $like);
        } else {
            $where[] = "(t.titulo LIKE ? ESCAPE '!' OR t.descricao LIKE ? ESCAPE '!')";
            array_push($par, $like, $like);
        }
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $pdo = pdo();

    $st = $pdo->prepare("SELECT COUNT(*) FROM tickets t JOIN users u ON u.id = t.user_id $sqlWhere");
    $st->execute($par);
    $total = (int) $st->fetchColumn();

    $limite = POR_PAGINA;
    $offset = (max(1, $pagina) - 1) * POR_PAGINA; // inteiros já validados: seguros para interpolar
    $st = $pdo->prepare(
        "SELECT t.id, t.titulo, t.categoria, t.prioridade, t.status, t.created_at, u.nome AS autor
           FROM tickets t JOIN users u ON u.id = t.user_id
           $sqlWhere
          ORDER BY t.created_at DESC, t.id DESC
          LIMIT $limite OFFSET $offset"
    );
    $st->execute($par);
    return [$st->fetchAll(), $total];
}

/** RF05 — contadores calculados no banco. null = todos (administrador). */
function contadores(?int $usuarioId): array
{
    $r = array_fill_keys(array_keys(STATUS), 0);
    if ($usuarioId === null) {
        $st = pdo()->query('SELECT status, COUNT(*) AS n FROM tickets GROUP BY status');
    } else {
        $st = pdo()->prepare('SELECT status, COUNT(*) AS n FROM tickets WHERE user_id = ? GROUP BY status');
        $st->execute([$usuarioId]);
    }
    foreach ($st->fetchAll() as $linha) {
        $r[$linha['status']] = (int) $linha['n'];
    }
    return $r;
}

function chamados_recentes(?int $usuarioId, int $n = 5): array
{
    $n = max(1, min(20, $n));
    $sql = 'SELECT t.id, t.titulo, t.prioridade, t.status, u.nome AS autor
              FROM tickets t JOIN users u ON u.id = t.user_id '
         . ($usuarioId === null ? '' : 'WHERE t.user_id = ? ')
         . "ORDER BY t.created_at DESC, t.id DESC LIMIT $n";
    $st = pdo()->prepare($sql);
    $st->execute($usuarioId === null ? [] : [$usuarioId]);
    return $st->fetchAll();
}

// ---------------------------------------------------------------- funcionário
/** RS06 — só devolve o chamado se ele pertence ao usuário. "Não existe" e "não é seu" são indistinguíveis. */
function chamado_do_usuario(int $id, int $usuarioId): ?array
{
    $st = pdo()->prepare(
        'SELECT t.*, u.nome AS autor, u.email AS autor_email
           FROM tickets t JOIN users u ON u.id = t.user_id
          WHERE t.id = ? AND t.user_id = ?'
    );
    $st->execute([$id, $usuarioId]);
    return $st->fetch() ?: null;
}

/** RF04 — o chamado SEMPRE nasce pendente (o valor vem do DEFAULT do banco, nunca do cliente). */
function criar_chamado(int $usuarioId, array $d): int
{
    pdo()->prepare('INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade) VALUES (?, ?, ?, ?, ?)')
         ->execute([$usuarioId, $d['titulo'], $d['descricao'], $d['categoria'], $d['prioridade']]);
    $id = (int) pdo()->lastInsertId();
    auditar($usuarioId, 'chamado_criado', "chamado #$id");
    return $id;
}

/**
 * Edita SOMENTE se for do usuário E estiver pendente — as duas condições dentro do próprio UPDATE
 * (não há intervalo entre "checar" e "alterar"). Retorna 'ok', 'inexistente' (404) ou 'bloqueado' (já em atendimento/resolvido).
 */
function editar_chamado_pendente(int $id, int $usuarioId, array $d): string
{
    $st = pdo()->prepare(
        "UPDATE tickets SET titulo = ?, descricao = ?, categoria = ?, prioridade = ?
          WHERE id = ? AND user_id = ? AND status = 'pendente'"
    );
    $st->execute([$d['titulo'], $d['descricao'], $d['categoria'], $d['prioridade'], $id, $usuarioId]);
    if ($st->rowCount() === 1) {
        auditar($usuarioId, 'chamado_editado', "chamado #$id");
        return 'ok';
    }
    return chamado_do_usuario($id, $usuarioId) === null ? 'inexistente' : 'bloqueado';
}

function excluir_chamado_pendente(int $id, int $usuarioId): string
{
    $st = pdo()->prepare("DELETE FROM tickets WHERE id = ? AND user_id = ? AND status = 'pendente'");
    $st->execute([$id, $usuarioId]);
    if ($st->rowCount() === 1) {
        auditar($usuarioId, 'chamado_excluido', "chamado #$id");
        return 'ok';
    }
    return chamado_do_usuario($id, $usuarioId) === null ? 'inexistente' : 'bloqueado';
}

// ---------------------------------------------------------------- administrador
function admin_chamado(int $id): ?array
{
    $st = pdo()->prepare(
        'SELECT t.*, u.nome AS autor, u.email AS autor_email
           FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * RF04 — só o administrador altera status e registra resposta (a página chama exigir_perfil antes).
 * O status só pode ficar igual ou avançar UM passo; regressão e salto são recusados.
 * Retorna null se deu certo, ou o texto do erro. Roda em transação com bloqueio da linha.
 */
function admin_atualizar_chamado(int $id, int $adminId, string $novoStatus, string $resposta): ?string
{
    if (!array_key_exists($novoStatus, STATUS)) {
        return 'Status inválido.';
    }
    if (mb_strlen($resposta) > 5000) {
        return 'A resposta pode ter no máximo 5000 caracteres.';
    }
    $pdo = pdo();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT status FROM tickets WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $atual = $st->fetchColumn();
        if ($atual === false) {
            $pdo->rollBack();
            return 'Chamado não encontrado.';
        }
        if ($novoStatus !== $atual && (PROXIMO_STATUS[$atual] ?? null) !== $novoStatus) {
            $pdo->rollBack();
            return 'Transição inválida: o fluxo é Pendente → Em atendimento → Resolvido, um passo por vez.';
        }
        $pdo->prepare('UPDATE tickets SET status = ?, resposta = ? WHERE id = ?')
            ->execute([$novoStatus, $resposta === '' ? null : $resposta, $id]);
        $pdo->commit();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
    auditar($adminId, 'chamado_atualizado', "chamado #$id: $atual -> $novoStatus");
    return null;
}

function admin_excluir_chamado(int $id, int $adminId): bool
{
    $st = pdo()->prepare('DELETE FROM tickets WHERE id = ?');
    $st->execute([$id]);
    if ($st->rowCount() === 1) {
        auditar($adminId, 'chamado_excluido_admin', "chamado #$id");
        return true;
    }
    return false;
}

function admin_auditoria(int $pagina): array
{
    $total = (int) pdo()->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $limite = 20;
    $offset = (max(1, $pagina) - 1) * $limite;
    $st = pdo()->query(
        "SELECT a.id, a.acao, a.detalhe, a.ip, a.created_at, u.nome AS usuario
           FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
          ORDER BY a.id DESC LIMIT $limite OFFSET $offset"
    );
    return [$st->fetchAll(), $total, $limite];
}

// ---------------------------------------------------------------- apresentação
function url_lista(string $base, array $filtros, int $pagina): string
{
    $q = array_filter($filtros, fn($v) => $v !== '');
    if ($pagina > 1) {
        $q['pagina'] = $pagina;
    }
    return $base . ($q ? '?' . http_build_query($q) : '');
}
