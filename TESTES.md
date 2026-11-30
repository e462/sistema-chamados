# TESTES — resultados

**Ambiente:** PHP 8.3.6 (servidor embutido) · MariaDB 10.11 · testes por HTTP real com `curl` + consultas SQL, executados em 30/11/2026.
**Personagens do desafio:** Carlos e Mariana (funcionários, com chamados distintos) e Roberto (administrador) — criados por `scripts/seed.php --demo`.
**Como repetir:** `bash tests/run-tests.sh` (apaga e recria o banco `chamados`). Saída completa da última execução: [`docs/resultado-testes.txt`](docs/resultado-testes.txt).

## Resultado geral

**290 verificações automatizadas por HTTP/SQL: 290 aprovadas, 0 reprovadas.** E mais **16 verificações em navegador real** (Chrome): todas aprovadas.
**Checklist da atividade: 12 aprovados / 0 reprovados / 0 não testados (12 testes).**

## Checklist de auditoria (seção 8 da atividade)

| # | Teste | Como foi feito | Esperado | Resultado |
|---|---|---|---|---|
| 1 | Acesso sem autenticação | `GET` direto em 10 páginas privadas (`/index.php`, `/chamados.php`, `/chamado.php?id=1`, `/admin/*`…) e `POST` em `/chamado-novo.php`, sem cookie | Bloqueado | ✅ **Aprovado** — todas respondem `303` para `/login.php`; nada gravado (14 verificações) |
| 2 | Credenciais inválidas | Senha errada, e-mail inexistente, campos vazios, senha como array | Falha | ✅ **Aprovado** — `401`, sem sessão; **mesma mensagem** para e-mail existente e inexistente (8) |
| 3 | Armazenamento de senhas | `SELECT` em `users`: formato do hash, busca por texto puro, salt, novo cadastro, `audit_log` | Nenhuma senha em texto | ✅ **Aprovado** — todos `$2y$` (bcrypt, 60 car.), hashes diferentes mesmo com a mesma senha (7) |
| 4 | IDOR | Carlos tenta chamados 4, 5 e 6 (da Mariana) por **visualizar, editar, excluir** (GET e POST com token válido); IDs inválidos (`0`, `-1`, `abc`, `1 OR 1=1`, `99999999999`…); listagem e busca | Acesso negado | ✅ **Aprovado** — `404` em tudo (mesma resposta de "não existe"); chamados da Mariana intactos (29) |
| 5 | Escalonamento de privilégios | Cadastro enviando `perfil=administrador`, `perfil=admin`, `role=…`, `is_admin=1`, `perfil[]=…`; depois tentar `/admin/*` com a conta criada | Continua funcionário | ✅ **Aprovado** — perfil gravado = `funcionario`; `/admin/*` → `403`; único admin segue sendo Roberto (10) |
| 6 | Acesso administrativo indevido | Carlos em `/admin/chamados.php`, `/admin/chamado.php`, `/admin/excluir.php`, `/admin/auditoria.php` (GET) e POST com token válido | Negado | ✅ **Aprovado** — `403`; chamado não alterado nem excluído; tentativas aparecem na auditoria (12) |
| 7 | Manipulação de status | Carlos edita enviando `status=resolvido`; cria chamado com `status`, `user_id` e `resposta` forjados; `POST /admin/chamado.php` como funcionário | Rejeitado pelo servidor | ✅ **Aprovado** — campo ignorado, chamado nasce `pendente` e do usuário da sessão; rota admin → `403` (11) |
| 8 | SQL Injection | `' OR '1'='1` em e-mail/senha do login; `'); DROP TABLE tickets; --` em título/descrição; `' OR 1=1 --`, `%`, `_`, `UNION SELECT` na busca; filtros e e-mail de cadastro | Tratado como dado | ✅ **Aprovado** — login recusado; payload gravado como **texto**; tabelas intactas; busca com `%`/`_` é literal (16) |
| 9 | XSS | `<script>`, `"><img onerror>`, `<svg onload>` em título/descrição, resposta do admin e nome de usuário; e-mail refletido no login | Não executa | ✅ **Aprovado** — saída escapada (`&lt;script&gt;`) em painel, lista, detalhe e telas do admin; CSP sem `unsafe-inline`/`unsafe-eval`, nenhum `<script>` embutido, e **nenhum `alert()` dispara no Chrome** (28) |
| 10 | CSRF | `POST` sem token e com token errado em criar/editar/excluir/logout/login/cadastro e nas ações do admin; token de **outra** sessão | Rejeitado | ✅ **Aprovado** — `403` e nada alterado; `GET /logout.php` → `405`; `GET` de exclusão só mostra confirmação (21) |
| 11 | Restrição de edição | Carlos tenta editar/excluir os chamados 2 (em atendimento) e 3 (resolvido), por GET e POST; e um chamado que o admin acabou de pôr em atendimento | Rejeitado | ✅ **Aprovado** — `403`; dados intactos; chamado pendente edita e exclui normalmente (21) |
| 12 | Encerramento da sessão | Logout (`POST` + token), depois reutilizar o **ID de sessão antigo** em `GET` e `POST` | Pedir login de novo | ✅ **Aprovado** — `303` para o login; o ID antigo deixa de valer no servidor (8) |

## Testes além da checklist (desafios adicionais e regras do RF)

| Área | O que foi verificado |
|---|---|
| Fluxo de status (RF04) | `pendente→resolvido` e regressões recusados (`422`); status inválido/array; resposta > 5000 caracteres; admin exclui qualquer chamado; autor visível ao admin |
| Painel (RF05) | Contadores do Carlos, da Mariana e do admin **iguais** ao `COUNT(*)` do banco; mudam ao abrir chamado; coluna "Autor" só para o admin |
| Validação (RS09) | Título vazio/curto/longo, descrição curta/longa, categoria e prioridade inválidas, campos-array; cadastro com nome vazio, e-mail inválido, senha curta/sem número/sem letra/73 bytes, confirmação diferente, e-mail duplicado (inclusive em MAIÚSCULAS) |
| Bloqueio de login | 5 falhas → conta bloqueada, até a senha certa é recusada; outra conta não é afetada; após o prazo volta a funcionar; **sem diferença de tempo** de resposta (teste de regressão do achado F1) |
| Expiração da sessão | Servidor de teste com limite de 2 s: após 3 s parado, a sessão expira e a tela de login avisa |
| Busca/filtro/paginação | 15 chamados → página 1 com 10, página 2 com 5; `pagina=abc`, `-1`, `9999` sem erro; filtros por status/prioridade; busca do admin por nome do autor |
| Auditoria | Tela só para o admin; as 10 ações principais são registradas; sem senhas no log |
| Cabeçalhos e arquivos | CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `no-store`; cookie `HttpOnly` + `SameSite=Lax`; `/.env`, `/src/*`, `/scripts/seed.php`, `/database/schema.sql` → `404`; path traversal; fixação de sessão; `seed.php` recusa rodar de novo |
| Integridade do banco | `UNIQUE`, `CHECK`, `ENUM`, FK inexistente e FK `RESTRICT` rejeitam dados inválidos **direto no SQL**; `DEFAULT 'funcionario'` |
| Saúde do servidor | 0 respostas HTTP 500 e 0 Warning/Notice/Deprecated no log durante toda a suíte |

## Falhas e correções durante o desenvolvimento (registro honesto)

1. **Primeira execução da suíte: 270 aprovadas, 4 reprovadas.** As 4 foram **erros do script de teste, não do sistema**:
   - 3 testes de CSRF usavam um helper (`postn`) que, sem corpo, mandava `GET` em vez de `POST` (por isso `200` em vez de `403`). Corrigido com `-X POST`. O sistema estava certo: o `GET` de exclusão só mostra a tela de confirmação, e os testes seguintes comprovaram que nada foi apagado.
   - 1 teste esperava que o logout enviasse `Set-Cookie` com data de 1970. Na prática o PHP troca o cookie por um **ID novo e anônimo** (a sessão antiga é destruída no servidor). O teste foi reescrito para checar isso, e o reuso do ID antigo já provava o encerramento.
2. **Achado F1 (vulnerabilidade real, fora da checklist):** vazamento por tempo de resposta na conta bloqueada — detalhes em [`SEGURANCA.md`](SEGURANCA.md). Corrigido e coberto por teste de regressão, que **falha** se a correção for removida.

## O que NÃO foi testado (limites honestos)

- **Navegador:** os fluxos principais foram testados em **Chrome** (`tests/e2e_navegador.py`, 16 verificações: botão do olho, criar/editar/excluir pela lista, XSS sem `alert()`, atendimento do admin, logout + voltar) e o visual foi conferido em capturas de tela (desktop e celular). **Não** foram testados Safari, Firefox nem Edge. Usabilidade real com pessoas não foi avaliada.
- **MySQL 8 / XAMPP:** testado em MariaDB 10.11. O SQL é padrão (`CHECK` exige MySQL ≥ 8.0.16 ou MariaDB ≥ 10.2).
- **HTTPS** (flag `Secure` do cookie), **proxy reverso**, **carga** e **concorrência real** (a atomicidade das regras foi garantida no desenho do SQL, mas não estressada).
- **Ferramentas de terceiros** (OWASP ZAP, sqlmap): não executadas.
- Os testes automatizados não substituem a **demonstração ao vivo**: repita pelo menos os testes 1, 4, 6, 7 e 12 no navegador antes de apresentar.

## Atualização: redesign e botões na lista (30/11/2026, à noite)

Depois da primeira versão, o aluno relatou que não conseguia excluir três chamados, pediu botão de mostrar senha e um visual melhor. Registro do que foi verificado:

- **"Não consigo excluir":** reproduzido em Chrome real — criar e excluir um chamado **pendente** funciona. Pela regra RF04, funcionário só edita/exclui chamado **pendente**; chamados em atendimento ou resolvidos só podem ser consultados, e **só o administrador** muda status/fecha. O botão de excluir existia apenas dentro da página do chamado; agora Editar/Excluir também aparecem na lista (só nas linhas pendentes), e a página explica a regra. Não foi possível ver a tela do aluno; se ainda falhar em chamado pendente, enviar print do erro.
- **Botão de mostrar/ocultar senha:** exigiu JavaScript. A CSP passou de `script-src 'none'` para `script-src 'self'` (só `/js/app.js`; scripts embutidos continuam bloqueados). Testes de CSP, de ausência de `<script>` embutido e de XSS foram reescritos/reexecutados — todos passam. Documentado em `SEGURANCA.md` (seção 4).
- **Achado do teste em navegador:** o botão "Sair" do menu é o primeiro botão `submit` da página — meu primeiro script de teste clicou nele por engano. Não é falha do sistema, mas a causa de 1 falso alarme no teste (seletor corrigido para `main form button`).
- **PHP:** o aluno roda PHP 8.5 (XAMPP); os testes aqui são em PHP 8.3.6. Nenhum aviso (Warning/Deprecated) apareceu no log do servidor em 8.3.
