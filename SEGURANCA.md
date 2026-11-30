# SEGURANCA — medidas implementadas e justificativas

Regra geral do projeto: **toda permissão é verificada no back-end**. Esconder um botão não é segurança —
mesmo sem o botão, as rotas `chamado-editar.php`, `chamado-excluir.php` e `admin/*` recusam a operação.

## 1. Requisitos obrigatórios (RS01–RS10)

| ID | Requisito | Onde está | Como funciona / por quê |
|---|---|---|---|
| RS01 | Senhas | `src/auth.php` → `cadastrar_funcionario()`, `tentar_login()`; `scripts/seed.php` | `password_hash(PASSWORD_DEFAULT)` (bcrypt, com salt) ao gravar e `password_verify()` ao entrar. Nunca existe senha em texto puro no banco, no log ou na auditoria. `password_needs_rehash()` atualiza hashes antigos. Senhas de 8 a 72 bytes (bcrypt ignora o que passa de 72: recusar é melhor que truncar em silêncio). |
| RS02 | Páginas privadas | `src/auth.php` → `exigir_login()`; chamada no topo de cada página privada | Sem sessão válida → `303` para `/login.php`. A validação é no servidor: a sessão guarda só o `id`, e o usuário é relido do banco a cada requisição. |
| RS03 | Permissões por perfil | `src/auth.php` → `exigir_perfil()` | Funcionário em página de admin (e vice-versa) → `403` e registro `acesso_negado` na auditoria. O perfil vem **do banco**, não da sessão nem do cliente. |
| RS04 | SQL Injection | `src/config.php`, `src/chamados.php`, `src/auth.php` | PDO com `EMULATE_PREPARES=false` (prepared statements reais) e **nenhum** valor do usuário concatenado em SQL. Os únicos números interpolados (`LIMIT/OFFSET`) são inteiros calculados no servidor. Em `LIKE`, `%` `_` e `!` do usuário são escapados (`like_literal`). |
| RS05 | XSS | `src/seguranca.php` → `e()`; todos os templates | Toda variável impressa em HTML passa por `htmlspecialchars(ENT_QUOTES)`. Camada extra: `Content-Security-Policy: default-src 'self'; script-src 'self'` — o navegador só executa o arquivo `/js/app.js` (botão de mostrar senha). Script **embutido** na página, `onclick=`/`onerror=`, `style=` e qualquer CDN continuam bloqueados, então um `<script>` ou `<img onerror>` injetado não roda. Sem CDN; sem `unsafe-inline`/`unsafe-eval`. |
| RS06 | IDOR | `src/chamados.php` → `chamado_do_usuario()` | O funcionário consulta `WHERE id = ? AND user_id = ?`. Chamado alheio devolve o mesmo `404` de chamado inexistente (não permite descobrir quais IDs existem). `user_id` na criação vem da sessão, nunca do formulário. |
| RS07 | CSRF | `src/seguranca.php` → `csrf_token()`, `csrf_validar()` | Token aleatório (32 bytes) por sessão, comparado com `hash_equals`, exigido em **todo** POST (login, cadastro, logout, criar/editar/excluir, ações do admin). Renovado no login. Cookie `SameSite=Lax` reforça. Logout e exclusão não são links GET. |
| RS08 | Sessão | `src/auth.php` → `tentar_login()`, `encerrar_sessao()`; `src/seguranca.php` → `iniciar_sessao()` | `session_regenerate_id(true)` no login (anti-fixação); `use_strict_mode`, `use_only_cookies`; cookie `HttpOnly`, `SameSite=Lax` e `Secure` em HTTPS. No logout: dados limpos e `session_destroy()` — o ID antigo deixa de existir no servidor. |
| RS09 | Validação | `validar_chamado()`, `validar_cadastro()` | Tamanhos, tipos, listas permitidas (categoria/prioridade/status), e-mail válido e normalizado, senha mínima, confirmação. Campos enviados como array não geram erro 500. O formulário usa `novalidate` de propósito: a validação do servidor é a que vale. |
| RS10 | Escalonamento de privilégios | `cadastrar_funcionario()`; `schema.sql` | O `INSERT` do cadastro público tem `'funcionario'` **escrito no SQL**. Não existe nenhuma rota que altere `perfil`. O administrador só é criado por `scripts/seed.php`, que recusa rodar pela web. Campos `perfil`, `role`, `is_admin` enviados no cadastro são ignorados (testado). |

## 2. Outras medidas

- **Regra de edição no SQL** (`editar_chamado_pendente`, `excluir_chamado_pendente`): `... AND user_id = ? AND status = 'pendente'` dentro do próprio `UPDATE/DELETE`. Não há janela entre "checar" e "alterar".
- **Fluxo de status** (`admin_atualizar_chamado`): transação com `SELECT ... FOR UPDATE`; só avança um passo (`pendente → em_atendimento → resolvido`); salto ou regressão são recusados. O funcionário nunca envia `status`: o chamado nasce `pendente` pelo `DEFAULT` do banco.
- **Mensagem de login única** ("E-mail ou senha inválidos…") para e-mail inexistente, senha errada e conta bloqueada; e `password_verify` com hash falso quando o e-mail não existe, para igualar o tempo de resposta.
- **Bloqueio temporário**: 5 falhas seguidas → conta bloqueada por 5 min (`users.failed_attempts`, `locked_until`; atualização atômica no SQL).
- **Expiração por inatividade**: 30 min (`SESSAO_INATIVIDADE`), com `session.gc_maxlifetime` alinhado.
- **Auditoria** (`audit_log`): login, falhas, bloqueios, logout, cadastro, criação/edição/exclusão/atualização de chamados e acessos negados. Não grava senhas nem o texto dos chamados. IP só de `REMOTE_ADDR` (cabeçalhos como `X-Forwarded-For` são forjáveis).
- **Cabeçalhos**: CSP restritiva, `X-Frame-Options: DENY` (clickjacking), `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store` (depois do logout o botão *voltar* não mostra dados), sem `X-Powered-By`.
- **Exposição de arquivos**: só `public/` é servido; `.env`, `src/`, `scripts/` e `database/` ficam fora (testado: `404`). `.env` no `.gitignore`.
- **Erros**: exceção não tratada vira página genérica `500` e o detalhe vai só para o log do servidor.
- **Banco como segunda barreira**: `UNIQUE(email)`, `ENUM`, `CHECK` contra texto vazio, FK `RESTRICT` (testados direto no SQL).
- **Redirecionamento aberto**: não existe parâmetro `next`; o destino pós-login é fixo.

## 3. Achados da auditoria

### Encontrado e corrigido
**F1 — Vazamento por tempo de resposta no bloqueio de conta** (gravidade: baixa/média).
*Onde:* `src/auth.php`, `tentar_login()`. *Problema:* a conta bloqueada saía do ramo sem calcular o hash e respondia em ~2 ms, contra ~62 ms nos outros casos. Quem medisse o tempo descobria quais e-mails existem e estão bloqueados, mesmo com a mensagem de erro idêntica.
*Como foi achado:* revisão do código **depois** de a checklist inteira passar — nenhum dos 12 testes pedidos detecta isso. Medido com `curl -w %{time_total}` (mediana de 7: inexistente 0,063 s · bloqueada 0,002 s).
*Correção:* `password_verify($senha, HASH_FALSO)` também no ramo bloqueado. Depois: 0,062 s × 0,063 s.
*Teste de regressão:* `tests/run-tests.sh` (E04). Verificado também que o teste **falha** quando a correção é removida (0,0026 s × 0,0616 s).

### Ajuste menor
`session.gc_maxlifetime` (padrão do PHP: 24 min) era menor que o limite de inatividade (30 min), então o coletor de lixo podia expirar a sessão antes do previsto. Passou a acompanhar `SESSAO_INATIVIDADE`.

## 4. Riscos conhecidos e NÃO corrigidos (identificados, não ignorados)

| Risco | Por que ficou |
|---|---|
| **Bloqueio de conta permite DoS dirigido**: quem sabe o e-mail de alguém pode bloqueá-lo errando a senha 5 vezes | Trade-off inerente ao bloqueio por conta. Mitigações possíveis: bloqueio por IP+conta, CAPTCHA, atraso progressivo. Fora do MVP. |
| **Cadastro revela se um e-mail já existe** ("Este e-mail já está cadastrado") | Necessário para o RF01 (e-mail único) sem fluxo de confirmação por e-mail. |
| **Sem limite de requisições por IP** (força bruta distribuída entre várias contas) | Exige infraestrutura (proxy/WAF/fail2ban). O bloqueio por conta cobre só o ataque a uma conta. |
| **Cookie `Secure` só em HTTPS** | No ambiente de teste local é HTTP. Em produção é obrigatório servir por HTTPS (README). |
| **Sem recuperação/troca de senha e sem reautenticação** para excluir | Fora do escopo do MVP (planejamento, "Won't"). |
| **Token CSRF é por sessão**, não por formulário | Suficiente com `SameSite=Lax` + `hash_equals`; token por formulário daria defesa extra. |
| **Collation `utf8mb4_unicode_ci` ignora acentos/caixa no e-mail** | Cadastro só aceita e-mails ASCII válidos; efeito no login é inofensivo (a senha continua exigida). |
| **CSP deixou de ser `script-src 'none'`** quando entrou o botão de mostrar senha (pedido de usabilidade) | Trade-off consciente: agora vale `script-src 'self'`. Continua bloqueando scripts embutidos, que é o caminho do XSS. Risco novo: se um dia houver upload de arquivos, nunca servir arquivo enviado pelo usuário no mesmo domínio como `.js`. |
| **Auditoria é só uma tabela** (quem tem acesso ao banco pode alterá-la) | Logs imutáveis exigiriam armazenamento externo. |

## 5. O que esta auditoria **não** cobre
Testes foram por HTTP (`curl`) contra PHP 8.3 + MariaDB 10.11. **Não** foram feitos: teste em navegador real, MySQL 8, HTTPS, testes de carga/concorrência real, varredura com ferramenta de terceiros (ex.: OWASP ZAP), revisão de configuração do servidor web de produção.
