# PLANEJAMENTO — Sistema Seguro de Chamados

Atividade Final de Desenvolvimento Full Stack (2026-2). Stack: **PHP 8.1+ (PDO) · MySQL/MariaDB · HTML/CSS sem framework**.

## 1. Interpretação do problema

Uma empresa quer substituir pedidos de suporte por mensagem por um sistema interno de chamados.
Dois perfis: **funcionário** (abre e acompanha os próprios chamados) e **administrador** (vê todos, responde, muda status).
O ponto central da atividade **não é o CRUD**, e sim garantir que as permissões **não possam ser contornadas**
por manipulação de interface ou URL. Por isso: toda regra é verificada no back-end, e o front-end é só conveniência.

## 2. Escopo do MVP (MoSCoW)

| Prioridade | Itens |
|---|---|
| **Must** | RF01 cadastro · RF02 login/logout · RF03 CRUD de chamados · RF04 fluxo de status · RF05 painel · RS01–RS10 |
| **Should** | Mensagens de erro claras, página 403/404/500 próprias, cabeçalhos de segurança, testes automatizados |
| **Could** (desafios adicionais) | Bloqueio por tentativas de login · registro de auditoria · expiração por inatividade · busca/filtro · paginação |
| **Won't** (fora do MVP) | Recuperação de senha por e-mail, anexos, notificações, edição de perfil, troca de senha, painel de gestão de usuários |

Os desafios adicionais foram incluídos porque sobrou tempo depois dos obrigatórios (e estão testados).

## 3. Backlog técnico priorizado

| # | Tarefa | Depende de | Requisitos | Critério de aceitação |
|---|---|---|---|---|
| B01 | Estrutura do repositório e `.env` | — | — | `.env` fora de `public/` e no `.gitignore` |
| B02 | `schema.sql` (users, tickets, audit_log) | B01 | RF03, RF04 | Importa em banco vazio; ENUM/CHECK/FK impedem dado inválido direto no banco |
| B03 | `scripts/seed.php` (admin + 2 funcionários + chamados) | B02 | RF01 | Roda só no terminal; senhas nunca ficam em texto puro no banco |
| B04 | Núcleo: conexão PDO, helpers (escape, CSRF, flash) | B01 | RS04, RS05, RS07 | Todas as consultas preparadas; toda saída escapada |
| B05 | Cadastro público (perfil sempre `funcionario`) | B03, B04 | RF01, RS01, RS09, RS10 | E-mail único; campo `perfil` enviado pelo cliente é ignorado |
| B06 | Login / logout / sessão segura | B05 | RF02, RS08 | ID da sessão regenerado no login; logout destrói a sessão |
| B07 | Guardas de acesso (`exigir_login`, `exigir_perfil`) | B06 | RS02, RS03 | Página privada sem sessão → redireciona; perfil errado → 403 |
| B08 | CRUD de chamados do funcionário | B07 | RF03, RF04, RS06 | Só vê/edita/exclui os próprios; só enquanto `pendente` |
| B09 | Área do administrador (listar todos, responder, mudar status, excluir) | B07 | RF03, RF04 | Só admin; status só avança `pendente → em_atendimento → resolvido` |
| B10 | Painel (contadores + últimos chamados) | B08, B09 | RF05 | Números vêm de `COUNT(*)` no banco e respeitam o perfil |
| B11 | Extras: bloqueio de login, auditoria, timeout, busca, paginação | B06–B10 | desafios | Cada um com teste |
| B12 | Testes automatizados + checklist de 12 testes de ataque | B08–B11 | seção 8 | `tests/run-tests.sh` passa; falhas viram correções |
| B13 | Documentação (README, SEGURANCA, TESTES, PROMPTS, RESPOSTAS) | B12 | seção 9 | Reflete só o que foi implementado e testado |

Ordem de implementação = ordem das dependências: **banco → autenticação → guardas → CRUD → painel → extras → auditoria**.

## 4. Arquitetura

Sem framework, com separação simples de responsabilidades:

```
public/      únicas páginas expostas ao navegador (document root)
  admin/     páginas só do administrador (cada uma chama exigir_perfil('administrador'))
src/
  config.php    .env + conexão PDO
  seguranca.php sessão segura, CSRF, escape, cabeçalhos
  auth.php      usuário logado, guardas de acesso, login/bloqueio
  chamados.php  regras de negócio e SQL dos chamados (propriedade, status)
  auditoria.php registro de ações
templates/   header.php / footer.php
database/    schema.sql
scripts/     seed.php (inicialização — só linha de comando)
tests/       run-tests.sh
```

**Onde ficam as permissões:** em `src/auth.php` (quem pode entrar na página) e `src/chamados.php`
(quem pode mexer em qual chamado). As páginas em `public/` só chamam essas funções — nenhuma regra de
autorização depende do HTML.

## 5. Decisões técnicas e justificativas

1. **PHP puro + PDO, sem framework.** Prazo de 2 h e foco em enxergar cada defesa no código; `PDO` com `EMULATE_PREPARES=false` garante prepared statements reais (RS04).
2. **Sessão no servidor (cookie de sessão PHP).** O navegador só guarda o ID aleatório; `HttpOnly`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id(true)` no login (RS08).
3. **Autorização na consulta SQL.** Em vez de "buscar e depois comparar", o funcionário consulta `WHERE id = ? AND user_id = ?`. Se o chamado não é dele, a resposta é a mesma de "não existe" (404) — não vaza a existência de chamados alheios (RS06).
4. **Regra de edição aplicada no `UPDATE`/`DELETE`.** `... AND status = 'pendente'` dentro da própria instrução: elimina a janela entre "checar" e "alterar" (condição de corrida).
5. **Perfil nunca vem do cliente.** O `INSERT` do cadastro público escreve `'funcionario'` direto no SQL; não existe nenhum endpoint que altere `perfil` (RS10). O admin só nasce no `seed.php`.
6. **CSRF por token de sessão** em todo POST (inclui login, cadastro e logout). Logout é POST, não link.
7. **Sem CDN; JavaScript mínimo e só em arquivo próprio.** CSS próprio e `Content-Security-Policy: default-src 'self'; script-src 'self'`: mesmo que um XSS escapasse do escape de saída, o navegador não executaria script injetado (scripts embutidos são bloqueados). Começou como `script-src 'none'`; passou a `'self'` quando foi pedido o botão de mostrar/ocultar senha (único uso de JavaScript).
8. **Status avança um passo por vez.** `pendente → em_atendimento → resolvido`; regressão ou salto é rejeitado no servidor.
9. **Dados do banco com defesa em profundidade.** `ENUM` para perfil/categoria/prioridade/status, `CHECK` contra texto vazio, `UNIQUE(email)`, FK `RESTRICT`.
10. **Resposta 404 para "não é seu" e 403 para "rota administrativa".** O primeiro evita enumeração de IDs; o segundo é uma rota que existe publicamente, então não há o que esconder.

## 6. Dados de teste

`scripts/seed.php` cria **Roberto** (administrador), **Carlos** e **Mariana** (funcionários), cada funcionário
com chamados distintos (exigência do desafio de segurança). Todos fictícios (`@empresa.test`).
