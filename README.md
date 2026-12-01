# Sistema Seguro de Chamados

MVP de um sistema interno de chamados de suporte técnico (Atividade Final — Desenvolvimento Full Stack 2026-2).
Funcionários abrem e acompanham chamados; o administrador atende. O foco é **autenticação, autorização e segurança**.

**Stack:** PHP 8.1+ (PDO) · MySQL 8 / MariaDB 10.5+ · HTML + CSS próprio (sem framework e sem CDN; o único JavaScript é o botão de mostrar/ocultar senha).

> **Repositório:** https://github.com/e462/sistema-chamados
| Documento | Conteúdo |
|---|---|
| [`PLANEJAMENTO.md`](PLANEJAMENTO.md) | Escopo do MVP, backlog técnico, arquitetura e decisões |
| [`SEGURANCA.md`](SEGURANCA.md) | Cada requisito RS01–RS10: onde está no código e por quê; achados da auditoria; limitações |
| [`TESTES.md`](TESTES.md) | Checklist dos 12 testes de ataque com resultado, o que **não** foi testado |
| [`PROMPTS.md`](PROMPTS.md) | Como a IA foi usada em cada etapa |
| [`RESPOSTAS.md`](RESPOSTAS.md) | Respostas às 15 perguntas da validação individual |

## Como instalar e rodar

**Requisitos:** PHP ≥ 8.1 com `pdo_mysql` (já vem no XAMPP) e um servidor MySQL/MariaDB.

1. **Crie o banco** — importe `database/schema.sql`
   (phpMyAdmin → *Importar*; ou terminal: `mysql -u root -p < database/schema.sql`).
   O arquivo cria o banco `chamados` e as tabelas `users`, `tickets` e `audit_log`.
2. **Configure a conexão** — copie `.env.example` para `.env` (na raiz do projeto) e preencha:
   ```
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=chamados
   DB_USER=root        # no XAMPP; em outros ambientes crie um usuário só para a aplicação
   DB_PASS=            # vazio no XAMPP
   ```
   O `.env` está no `.gitignore`: **nunca** vai para o repositório.
3. **Rode o script de inicialização** (cria o administrador, dois funcionários e chamados de exemplo):
   ```bash
   php scripts/seed.php --demo      # senha fixa "Demo@2026" (só ambiente local)
   php scripts/seed.php             # senhas ALEATÓRIAS, exibidas uma única vez
   ```
   No XAMPP/Windows, se o `php` não for reconhecido: `C:\xampp\php\php.exe scripts\seed.php --demo`.
   O script só roda pelo terminal e se recusa a rodar se já existirem usuários.
4. **Suba o servidor** a partir da raiz do projeto:
   ```bash
   php -S localhost:8080 -t public
   ```
5. Abra <http://localhost:8080>.

### Usuários de exemplo (fictícios)

| Usuário | E-mail | Perfil | Senha (com `--demo`) |
|---|---|---|---|
| Roberto | `roberto@empresa.test` | Administrador | `Demo@2026` |
| Carlos | `carlos@empresa.test` | Funcionário | `Demo@2026` |
| Mariana | `mariana@empresa.test` | Funcionário | `Demo@2026` |

Qualquer pessoa que se cadastre em `/register.php` recebe **sempre** o perfil de funcionário.

## Teste rápido no navegador (≈ 2 min)

1. Entre como **Carlos** → o painel mostra só os chamados dele (1 pendente, 1 em atendimento, 1 resolvido).
2. Abra `/chamado.php?id=4` (é da Mariana) → **404**. Tente também `/admin/chamados.php` → **403**.
3. Abra um chamado pendente → **Editar**/**Excluir** funcionam. Abra o "Falha de conexão" (em atendimento) → só consulta.
4. Clique em **Sair** e use o botão *voltar* do navegador → precisa entrar de novo.
5. Entre como **Roberto** → vê todos os chamados com o autor; abra um, mude o status para *Em atendimento* e escreva uma resposta.
6. Volte como Carlos e veja a resposta no chamado.

## Testes automatizados

```bash
bash tests/run-tests.sh          # 290 verificações HTTP + SQL
```

⚠️ O script **apaga e recria o banco `chamados`** (e roda `seed.php --demo`) — use só em ambiente de desenvolvimento.
Precisa de `curl` e do cliente `mariadb`/`mysql` com acesso administrativo (`ROOT_SQL="mysql -u root -pSENHA"` se necessário).
Resultado da última execução: [`docs/resultado-testes.txt`](docs/resultado-testes.txt) e [`docs/resultado-e2e-navegador.txt`](docs/resultado-e2e-navegador.txt).

Teste opcional **em navegador de verdade** (Chrome via Playwright: login, botão do olho, criar/editar/excluir pela lista,
XSS sem `alert()`, atendimento do admin, logout + voltar): `pip install playwright` e
`BASE=http://localhost:8080 CHROME=/caminho/do/chrome python3 tests/e2e_navegador.py` (num banco recém-criado pelo seed).

## Visual

Tema **preto, branco e vermelho**, em `public/css/style.css` (variáveis de cor no topo do arquivo: troque `--vermelho` para mudar o destaque).
Menu lateral, painel com cartões de contagem, linha do tempo do status (Pendente → Em atendimento → Resolvido),
botões **Editar/Excluir** na própria lista (só em chamados pendentes) e botão de **mostrar/ocultar senha** no login e no cadastro.

## Estrutura

```
public/        único diretório exposto ao navegador (document root): páginas, css/, js/, favicon
  admin/       páginas do administrador
src/           config (PDO/.env), seguranca, auth, chamados, auditoria, visual (ícones e etiquetas)
templates/     header.php (3 layouts), footer.php, lista.php, form-chamado.php, stepper.php
database/      schema.sql
scripts/       seed.php (inicialização; só linha de comando)
tests/         run-tests.sh
docs/          resultado-testes.txt
```

## Em produção (o que muda)

- Sirva **somente por HTTPS**: com HTTPS o cookie de sessão passa a receber a flag `Secure` automaticamente.
- Use um usuário de banco só com os privilégios necessários, nunca o `root`.
- Aponte o servidor web para `public/` e mantenha `src/`, `.env` e `scripts/` fora dele.
- Não use `--demo` no `seed.php`.
