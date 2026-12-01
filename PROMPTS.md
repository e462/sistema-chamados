# PROMPTS — como a IA foi usada

> Registro do que foi **realmente** pedido à IA e do que ela fez em cada etapa. Se você (aluno) usou outros prompts
> próprios, acrescente-os na seção 3 — a atividade pede os "principais prompts utilizados".

## 1. Instrução efetiva dada à IA

A atividade inteira foi entregue à IA (Claude) pelo aluno anexando o PDF da **Atividade Final — Sistema seguro de chamados**,
sem texto adicional, no mesmo padrão das tarefas anteriores da disciplina: a IA interpreta o PDF e produz a entrega completa.
A atividade permite desenvolvimento integral com IA, desde que o aluno consiga explicar e demonstrar (por isso existe o `RESPOSTAS.md`).

## 2. Aplicação do roteiro da atividade (etapas 1 a 4)

| Etapa do roteiro | Como foi aplicado | Commit |
|---|---|---|
| **1 – Planejamento** | Releitura dos requisitos (RF01–RF05, RS01–RS10), MoSCoW do escopo, backlog técnico priorizado com dependências, arquitetura simples e critérios de aceitação — **sem código** (`PLANEJAMENTO.md`) | `a55bddf` |
| **2 – Modelagem** | `schema.sql` com tipos, chaves, `ENUM`, `CHECK`, `DEFAULT` e FKs justificados em comentários; `seed.php` com Roberto, Carlos e Mariana (dados fictícios, senhas só como hash) | `c23f05f` |
| **3 – Implementação incremental** | Uma funcionalidade por vez, na ordem das dependências: autenticação (cadastro/login/logout/sessão/CSRF/guardas) → CRUD do funcionário → área do administrador, painel, busca e paginação. Cada passo foi testado por HTTP antes de seguir | `3655ef8`, `804f3cf` |
| **4 – Auditoria** | Suíte `tests/run-tests.sh` com os 12 ataques da checklist + extras; depois uma **revisão de código como auditor** ("não presuma que está seguro"), que achou a falha F1 (tempo de resposta no bloqueio de conta) | `4572a89`, `133fdc7` |

### Prompts de referência da atividade (adaptados)

- **Planejamento:** "Analise os requisitos… tenho 120 minutos com PHP e MySQL… backlog priorizado, dependências, arquitetura simples, critérios de aceitação. Ainda não escreva código."
- **Modelagem:** "Proponha a modelagem relacional MySQL, justifique tipos/chaves/restrições, gere o SQL de criação e um script seguro de inicialização com um admin, dois funcionários e chamados de exemplo, apenas dados fictícios."
- **Implementação:** "Implemente a próxima funcionalidade do backlog respeitando os requisitos de segurança e a arquitetura; não modifique o que já foi validado; explique arquivos, decisões e como testar manualmente."
- **Auditoria:** "Atue como auditor de segurança… analise autenticação, autorização, SQL Injection, XSS, CSRF, IDOR, sessões e escalonamento… identifique falhas concretas, classifique a gravidade e proponha testes; não altere o código até aprovar."

## 3. Prompts próprios do aluno

Prompts que eu (Lucas) escrevi durante o desenvolvimento, com a redação ajustada
para ficar legível. O conteúdo de cada pedido é o que realmente enviei.

### 3.1 Definir o projeto
> Envio o PDF da Atividade Final (sistema de chamados seguro em PHP + MySQL,
> com perfis funcionário e administrador). Quero seguir esse PDF e entregar o
> sistema completo, com documentação (README, PLANEJAMENTO, SEGURANCA, TESTES,
> PROMPTS) e histórico de commits.

**Resultado:** sistema completo, testado e documentado.
**O que revisei:** testei no meu computador com XAMPP e confirmei que abre e funciona.

### 3.2 Corrigir a exclusão de chamados
> Dá para abrir chamados, mas não consigo excluí-los. Tenho 3 chamados abertos
> que não consigo fechar.

**Resultado:** a IA explicou a regra RF04 (funcionário só edita e exclui chamado
com status "pendente") e deixou os botões Editar/Excluir visíveis na lista.
**O que aprendi:** a restrição é uma regra de segurança, não um erro do sistema.

### 3.3 Botão de mostrar senha
> Quero um botão de mostrar/ocultar a senha na tela de login.

**Resultado:** botão implementado em `public/js/app.js`, sem biblioteca externa
(para manter a política CSP restrita).

### 3.4 Redesenho do front-end
> O front-end está fraco. Quero uma paleta de preto, branco e detalhes em
> vermelho, com as áreas da tela mais bem divididas por setor, e o site em
> geral mais bonito.

**Resultado:** novo `style.css` com layout lateral (sidebar), cartões de resumo
e tema preto/branco/vermelho.

### 3.5 Cores nas tags
> Quero cores nas tags de status (pendente, em atendimento, resolvido) e de
> prioridade: verde, amarelo e vermelho no status; laranja na prioridade média,
> amarelo na baixa e vermelho forte na alta. Pode mandar só o CSS, que eu
> troco direto na pasta.

**Resultado:** `style.css` atualizado e substituído por mim na pasta do projeto.

### 3.6 Publicação
> Como publico o projeto no GitHub usando o GitHub Desktop?

**Resultado:** passo a passo seguido por mim; repositório publicado em
https://github.com/e462/sistema-chamados

## 4. Decisões/sugestões da IA que foram revistas

| Situação | Abordagem inicial ou alternativa considerada | O que ficou |
|---|---|---|
| `rowCount()` do PDO | Padrão do MySQL conta só linhas **alteradas**: salvar um chamado sem mudar nada pareceria "chamado não encontrado" | Ativado `PDO::MYSQL_ATTR_FOUND_ROWS` em `src/config.php` |
| Teste de logout | Esperava `Set-Cookie` com data de 1970 | O PHP entrega um ID novo e anônimo; teste reescrito para conferir isso |
| Helper de teste `postn` | Mandava `GET` quando não havia corpo, gerando 3 falhas falsas | Corrigido com `-X POST`; sistema estava correto |
| Mensagens de login | Considerado distinguir "conta bloqueada" de "senha errada" (mais amigável) | Mensagem única, para não revelar quais e-mails existem |
| Conta bloqueada (achado F1) | Ramo do bloqueio saía sem calcular hash (mais rápido) | `password_verify` com hash falso para igualar o tempo; teste de regressão |
| `session.gc_maxlifetime` | Padrão do PHP (24 min) menor que o limite de 30 min | Alinhado ao limite de inatividade |
| Segurança vs. conveniência | Considerado carregar Bootstrap por CDN | Descartado: CSS próprio permite CSP `default-src 'self'` (sem CDN) |
| Botão de mostrar senha (pedido do aluno) | CSP `script-src 'none'` não permite JavaScript | Trade-off: `script-src 'self'` com um único arquivo `/js/app.js`; scripts embutidos seguem bloqueados; testes ajustados e risco documentado em `SEGURANCA.md` |
| Truque CSS para mostrar senha | Considerado trocar `type=password` por `type=text` + `-webkit-text-security` (sem JS) | Descartado: não funciona em todos os navegadores e prejudica gerenciadores de senha |

## 5. Limites do uso de IA neste projeto

- A IA afirmar que o código é seguro **não** vale: o que vale são os testes (`TESTES.md`) — e mesmo eles só cobrem o que foi testado (veja "O que NÃO foi testado").
- Toda a documentação foi escrita refletindo o que foi implementado e executado; riscos conhecidos e não corrigidos estão listados em `SEGURANCA.md` (seção 4).

## 6. Pedidos posteriores do aluno (30/11/2026)

Prompt (resumo, nas palavras do aluno): *"não consigo excluir 3 pedidos abertos; quero botão de mostrar senha na tela de login; deixa o front-end mais bonito, paleta preto, branco e vermelho, e setorize mais as coisas"*.
Resultado: investigação do "excluir" em Chrome real (funciona para pendentes; regra RF04 explicada na tela), botões Editar/Excluir na lista, botão do olho, novo tema com menu lateral, cartões, linha do tempo de status e telas de login/cadastro em dois painéis; testes atualizados e teste de navegador (`tests/e2e_navegador.py`).
