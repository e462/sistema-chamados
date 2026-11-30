# RESPOSTAS — validação individual (seção 11 da atividade)

Respostas baseadas no que **está implementado** neste repositório. Leia, rode o sistema e consiga explicar cada uma com suas palavras.

**1. Diferença entre autenticação e autorização?**
Autenticação responde "**quem é você?**" (login: e-mail + senha → sessão). Autorização responde "**o que você pode fazer?**" (perfil e propriedade do registro). Aqui: `tentar_login()` autentica; `exigir_perfil()` e `chamado_do_usuario()` autorizam. Estar logado não dá direito de ver o chamado de outra pessoa.

**2. Por que senhas não devem ficar em texto puro?**
Se o banco vazar (backup, SQL Injection, funcionário de TI curioso), todas as contas ficam expostas — e as pessoas reutilizam senhas em outros sites. Com hash, quem rouba o banco não tem a senha, e cada senha precisa ser quebrada separadamente.

**3. Diferença entre hashing e criptografia?**
Criptografia é **reversível** com a chave (cifra/decifra); serve quando o dado precisa ser lido de volta. Hash é **de mão única**: não há como "desfazer"; só se confere recalculando e comparando. Para senha não precisamos recuperar o valor, só conferir — por isso `password_hash()` (bcrypt, com *salt* e custo ajustável), não criptografia.

**4. Como o sistema identifica o usuário autenticado?**
Após o login, o PHP cria uma **sessão no servidor**; o navegador guarda só o ID aleatório num cookie (`CHAMADOSID`, `HttpOnly`, `SameSite=Lax`). Na sessão fica apenas `uid`. A cada requisição, `usuario_atual()` (`src/auth.php`) lê o `uid` e busca nome e perfil no banco.

**5. Em qual arquivo é feita a verificação das permissões?**
Em **`src/auth.php`** (`exigir_login()` e `exigir_perfil()`, chamadas no topo de cada página) e **`src/chamados.php`** (a regra de propriedade: `WHERE id = ? AND user_id = ?`, e a regra "só pendente" dentro do `UPDATE/DELETE`). Nenhuma permissão depende do HTML.

**6. Por que ocultar um botão não impede uma operação indevida?**
Porque o atacante não precisa do botão: basta montar a requisição (digitar a URL, usar `curl`, editar o HTML). O que protege é o servidor recusar. Prova: o funcionário não vê "Editar" num chamado em atendimento, mas mesmo enviando o POST na mão recebe `403` (teste 11).

**7. O que acontece se um funcionário alterar o ID de um chamado na URL?**
Se o chamado é de outra pessoa, recebe **404** — a consulta já filtra por `user_id`, então "não é seu" fica igual a "não existe" (não dá para descobrir quais IDs existem). Vale para visualizar, editar e excluir (teste 4). IDs inválidos (`abc`, `1 OR 1=1`, `0`) também dão 404.

**8. Como prepared statements ajudam contra SQL Injection?**
O SQL (com `?`) é enviado ao banco **separado** dos valores. O valor nunca é interpretado como código, só como dado. Com `EMULATE_PREPARES=false` essa separação é feita pelo próprio servidor MySQL. Teste 8: o título `'); DROP TABLE tickets; --` foi gravado como texto e a tabela continuou lá.

**9. Qual a finalidade do token CSRF?**
Impedir que **outro site** faça o navegador do usuário logado disparar uma ação sem querer (o navegador envia o cookie de sessão automaticamente). O formulário legítimo carrega um token secreto da sessão; o site malicioso não consegue conhecê-lo. Sem token válido → `403` (teste 10).

**10. Como a aplicação impede que um funcionário se torne administrador?**
(1) O cadastro público grava `'funcionario'` **direto no SQL**, ignorando qualquer campo `perfil` enviado; (2) não existe rota que altere perfil; (3) o admin só é criado por `scripts/seed.php`, que só roda pelo terminal; (4) o perfil é lido do banco a cada requisição, não confiado da sessão. Teste 5.

**11. Por que validar só no front-end não basta?**
O front-end roda no computador do usuário, que pode desligar, alterar ou contornar (DevTools, `curl`). Validação de verdade é a do servidor. Por isso os formulários usam `novalidate` de propósito, para a validação do servidor aparecer; ela confere tamanhos, listas permitidas, e-mail, senha e tipos.

**12. Como garantir que o logout encerra a sessão?**
`encerrar_sessao()` limpa `$_SESSION` e chama `session_destroy()`: a sessão **deixa de existir no servidor**, então o ID antigo não vale mais, mesmo que alguém o tenha copiado. Logout é POST com token CSRF, e as páginas têm `Cache-Control: no-store`. Teste 12: reutilizar o ID antigo → `303` para o login.

**13. Qual vulnerabilidade a IA identificou na auditoria?**
**F1:** a conta bloqueada respondia em ~2 ms e as demais em ~62 ms (porque saía antes de calcular o hash). Pela diferença de tempo dava para descobrir quais e-mails existem e estão bloqueados, mesmo com mensagem de erro idêntica. Os 12 testes da checklist não pegavam isso; foi achada na revisão do código. Corrigido com `password_verify` com hash falso no ramo bloqueado, e há teste de regressão. Detalhes em `SEGURANCA.md`.

**14. Qual decisão sugerida pela IA você precisou revisar ou modificar?**
Exemplos reais (tabela completa em `PROMPTS.md`, seção 4): o ramo do bloqueio sem hash (F1, corrigido); o `rowCount()` do PDO, que por padrão conta só linhas *alteradas* e faria "salvar sem mudar nada" parecer erro (ativado `MYSQL_ATTR_FOUND_ROWS`); e o teste de logout, que esperava um cookie expirado mas o PHP entrega um ID novo. **Se você revisou outra sugestão por conta própria, troque/acrescente aqui — é a resposta que mais mostra que você entendeu o projeto.**

**15. Como você demonstraria que o controle de acesso funciona?**
Ao vivo, em ~3 minutos: (a) sem login, abrir `/chamados.php` → vai para o login; (b) como **Carlos**, abrir `/chamado.php?id=4` (é da Mariana) → 404; (c) ainda como Carlos, abrir `/admin/chamados.php` → 403; (d) tentar editar o chamado em atendimento → 403; (e) logout e *voltar* → pede login; (f) como **Roberto**, o admin vê tudo e muda status. Depois, `bash tests/run-tests.sh` mostra os 12 itens aprovados (`TESTES.md`).
