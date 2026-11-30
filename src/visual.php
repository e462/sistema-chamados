<?php
declare(strict_types=1);

/**
 * Apresentação: ícones SVG (inline, sem arquivos externos), etiquetas de status/prioridade e pedaços de HTML repetidos.
 * Tudo aqui devolve HTML que já foi escapado com e() ou que é texto fixo escrito por nós.
 */

function icone(string $nome, int $tam = 18): string
{
    static $caminhos = [
        'painel'   => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'lista'    => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'mais'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'escudo'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'sair'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'editar'   => '<path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>',
        'lixeira'  => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'olho'     => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'olho-off' => '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>',
        'check'    => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'relogio'  => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'ferramenta' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'voltar'   => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'busca'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'usuario'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'prancheta' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'alerta'   => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'cadeado'  => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    ];
    $d = $caminhos[$nome] ?? '';
    return '<svg class="ico" width="' . $tam . '" height="' . $tam . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

function tag_status(string $s): string
{
    return '<span class="tag tag-' . e($s) . '">' . e(STATUS[$s] ?? $s) . '</span>';
}

function tag_prioridade(string $p): string
{
    return '<span class="tag tag-prio-' . e($p) . '">' . e(PRIORIDADES[$p] ?? $p) . '</span>';
}

function iniciais(string $nome): string
{
    return mb_strtoupper(mb_substr(trim($nome), 0, 1)) ?: '?';
}

/** Cabeçalho de página: título + subtítulo à esquerda, botões à direita ($acoes é HTML confiável montado pelo chamador). */
function topo_pagina(string $titulo, string $sub = '', string $acoes = ''): string
{
    return '<div class="pagina-topo"><div><h1>' . e($titulo) . '</h1>'
         . ($sub !== '' ? '<p class="sub">' . e($sub) . '</p>' : '')
         . '</div>' . ($acoes !== '' ? '<div class="pagina-acoes">' . $acoes . '</div>' : '') . '</div>';
}

/** Campo de senha com botão "mostrar/ocultar" (o botão só aparece quando o JavaScript carrega). */
function campo_senha(string $id, string $nome, string $rotulo, string $autocomplete, ?string $erro = null): string
{
    return '<label for="' . e($id) . '">' . e($rotulo) . '</label>'
         . '<div class="campo-senha">'
         . '<input type="password" id="' . e($id) . '" name="' . e($nome) . '" autocomplete="' . e($autocomplete) . '"'
         . ($erro ? ' class="invalido"' : '') . ' required>'
         . '<button type="button" class="ver-senha" data-alvo="' . e($id) . '" aria-pressed="false" aria-label="Mostrar senha" title="Mostrar/ocultar senha">'
         . '<span class="ico-on">' . icone('olho') . '</span><span class="ico-off">' . icone('olho-off') . '</span></button>'
         . '</div>'
         . ($erro ? '<p class="erro-campo">' . e($erro) . '</p>' : '');
}
