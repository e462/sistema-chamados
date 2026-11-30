#!/usr/bin/env bash
# Testes automatizados de autenticação, autorização e segurança (HTTP real + SQL).
#
#   bash tests/run-tests.sh
#
# ATENÇÃO: este script APAGA E RECRIA o banco "chamados" e roda scripts/seed.php --demo
# (senha de demonstração Demo@2026). Use só em ambiente de desenvolvimento.
#
# Requisitos: bash, curl, php, cliente mariadb/mysql com acesso administrativo e o arquivo .env
# apontando para um usuário da aplicação. Variáveis opcionais:
#   ROOT_SQL="mysql -u root -pSENHA"   (padrão: "mariadb -uroot")
#   PORT=8089  PORT2=8090              (portas dos dois servidores PHP de teste)
set -u
cd "$(dirname "$0")/.."

PORT=${PORT:-8089}
PORT2=${PORT2:-8090}
B="http://127.0.0.1:$PORT"
B2="http://127.0.0.1:$PORT2"
ROOT_SQL=${ROOT_SQL:-"mariadb -uroot"}
LOG=/tmp/chamados-servidor.log
TMP=$(mktemp -d)

PASS=0; FAIL=0; SEC=""
declare -A SP SF
trap 'kill $PID1 $PID2 2>/dev/null; rm -rf "$TMP"' EXIT

# ------------------------------------------------------------------ helpers
q()    { $ROOT_SQL --default-character-set=utf8mb4 -N -B chamados -e "$1" 2>&1; }
qerr() { $ROOT_SQL chamados -e "$1" 2>&1 | grep -m1 ERROR; }
sec()  { SEC="$1"; SP[$1]=0; SF[$1]=0; echo; echo "== $1 — $2"; }
ok()   { PASS=$((PASS+1)); SP[$SEC]=$((${SP[$SEC]}+1)); echo "  ok   $1"; }
bad()  { FAIL=$((FAIL+1)); SF[$SEC]=$((${SF[$SEC]}+1)); echo "  FAIL $1 ${2:-}"; }
check()    { if [ "$2" == "$3" ]; then ok "$1"; else bad "$1" "(obtido='$2' esperado='$3')"; fi; }
contains() { if grep -qF -- "$3" <<<"$2"; then ok "$1"; else bad "$1" "(não contém: $3)"; fi; }
lacks()    { if grep -qF -- "$3" <<<"$2"; then bad "$1" "(contém: $3)"; else ok "$1"; fi; }

code() { curl -s -o /dev/null -w '%{http_code}' -b "$1" "$B$2"; }          # GET autenticado por jar
body() { curl -s -b "$1" "$B$2"; }
anon() { curl -s -o /dev/null -w '%{http_code}' "$B$1"; }                  # GET sem cookie
tok()  { curl -s -c "$1" -b "$1" "$B$2" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { # jar email [senha] -> http code
  rm -f "$1"; local t; t=$(tok "$1" /login.php)
  curl -s -o /dev/null -w '%{http_code}' -c "$1" -b "$1" --data-urlencode "csrf=$t" \
       --data-urlencode "email=$2" --data-urlencode "senha=${3:-Demo@2026}" "$B/login.php"
}
postf() { # jar caminho página-do-token args-curl...  -> POST COM token válido
  local j=$1 p=$2 tp=$3; shift 3; local t; t=$(tok "$j" "$tp")
  curl -s -o /dev/null -w '%{http_code}' -c "$j" -b "$j" --data-urlencode "csrf=$t" "$@" "$B$p"
}
postn() { # jar caminho args-curl... -> POST SEM token
  local j=$1 p=$2; shift 2
  curl -s -o /dev/null -w '%{http_code}' -X POST -c "$j" -b "$j" "$@" "$B$p"
}
postbad() { # jar caminho args... -> POST com token ERRADO
  local j=$1 p=$2; shift 2
  curl -s -o /dev/null -w '%{http_code}' -c "$j" -b "$j" --data-urlencode "csrf=0000000000000000" "$@" "$B$p"
}
novo() { # jar titulo descricao [categoria] [prioridade] -> id do chamado criado (via banco)
  postf "$1" /chamado-novo.php /chamado-novo.php --data-urlencode "titulo=$2" --data-urlencode "descricao=$3" \
        --data-urlencode "categoria=${4:-software}" --data-urlencode "prioridade=${5:-media}" >/dev/null
  q "SELECT MAX(id) FROM tickets"
}
linhas() { grep -o 'href="/chamado.php?id=' <<<"$1" | wc -l; }
status() { q "SELECT status FROM tickets WHERE id=$1"; }
total()  { q "SELECT COUNT(*) FROM tickets"; }

# ------------------------------------------------------------------ preparação
echo "Preparando: recriando o banco e subindo os servidores PHP de teste..."
$ROOT_SQL -e "DROP DATABASE IF EXISTS chamados" || { echo "Sem acesso administrativo ao banco (ROOT_SQL)."; exit 2; }
$ROOT_SQL < database/schema.sql || exit 2
SEED=$(php scripts/seed.php --demo) || { echo "$SEED"; exit 2; }
: > "$LOG"
php -S 127.0.0.1:$PORT -t public >>"$LOG" 2>&1 & PID1=$!
SESSAO_INATIVIDADE=2 php -S 127.0.0.1:$PORT2 -t public >>"$LOG" 2>&1 & PID2=$!
sleep 1.5
[ "$(anon /login.php)" == "200" ] || { echo "Servidor de teste não subiu (porta $PORT ocupada?)"; exit 2; }

C=$TMP/carlos; M=$TMP/mariana; R=$TMP/roberto
login $C carlos@empresa.test >/dev/null; login $M mariana@empresa.test >/dev/null; login $R roberto@empresa.test >/dev/null
# Chamados do seed: Carlos = 1 pendente, 2 em atendimento, 3 resolvido | Mariana = 4 pendente, 5 em atendimento, 6 pendente
N0=$(total)

# ------------------------------------------------------------------ A01
sec A01 "Acesso sem autenticação"
for p in /index.php /chamados.php /chamado.php?id=1 /chamado-novo.php /chamado-editar.php?id=1 /chamado-excluir.php?id=1 \
         /admin/chamados.php /admin/chamado.php?id=1 /admin/excluir.php?id=1 /admin/auditoria.php; do
  check "GET $p sem login -> 303" "$(anon "$p")" "303"
done
check "redireciona para /login.php" "$(curl -s -o /dev/null -w '%{redirect_url}' "$B/index.php")" "$B/login.php"
check "POST /chamado-novo.php sem login -> 303" "$(curl -s -o /dev/null -w '%{http_code}' -d 'titulo=abc&descricao=aaaaaaaaaaaa&categoria=rede&prioridade=alta' $B/chamado-novo.php)" "303"
check "nada foi gravado" "$(total)" "$N0"
check "página privada não vaza conteúdo sem login" "$(curl -s $B/index.php | wc -c)" "0"

# ------------------------------------------------------------------ A02
sec A02 "Credenciais inválidas"
J=$TMP/inv
check "senha errada -> 401" "$(login $J carlos@empresa.test senhaErrada1)" "401"
check "sem sessão após falha: /index.php -> 303" "$(code $J /index.php)" "303"
check "e-mail inexistente -> 401" "$(login $J ninguem@empresa.test Demo@2026)" "401"
M1=$(curl -s -c $TMP/x -b $TMP/x --data-urlencode "csrf=$(tok $TMP/x /login.php)" -d 'email=carlos@empresa.test&senha=errada123' $B/login.php | grep -o 'E-mail ou senha[^<]*')
M2=$(curl -s -c $TMP/y -b $TMP/y --data-urlencode "csrf=$(tok $TMP/y /login.php)" -d 'email=ninguem@empresa.test&senha=errada123' $B/login.php | grep -o 'E-mail ou senha[^<]*')
check "mesma mensagem para e-mail existente e inexistente" "$M1" "$M2"
check "campos vazios -> 401" "$(login $J '' '')" "401"
check "senha como array -> sem erro 500" "$(curl -s -o /dev/null -w '%{http_code}' -c $J -b $J --data-urlencode "csrf=$(tok $J /login.php)" -d 'email=carlos@empresa.test&senha[]=x' $B/login.php)" "401"
check "senha correta -> 303" "$(login $J carlos@empresa.test)" "303"
check "usuário já logado em /login.php é redirecionado" "$(code $J /login.php)" "303"

# ------------------------------------------------------------------ A03
sec A03 "Armazenamento de senhas"
check "nenhuma senha fora do formato bcrypt" "$(q "SELECT COUNT(*) FROM users WHERE password_hash NOT LIKE '\$2y\$%'")" "0"
check "senha de demonstração não aparece em nenhuma coluna" "$(q "SELECT COUNT(*) FROM users WHERE password_hash LIKE '%Demo@2026%' OR nome LIKE '%Demo@2026%' OR email LIKE '%Demo@2026%'")" "0"
check "hashes têm 60 caracteres" "$(q "SELECT COUNT(*) FROM users WHERE CHAR_LENGTH(password_hash)=60")" "3"
check "mesma senha, hashes diferentes (salt)" "$(q "SELECT COUNT(DISTINCT password_hash) FROM users")" "3"
J=$TMP/novo1
t=$(tok $J /register.php)
curl -s -o /dev/null -c $J -b $J --data-urlencode "csrf=$t" -d 'nome=Teste Hash&email=hash@empresa.test&senha=SenhaSegura1&confirmacao=SenhaSegura1' $B/register.php
check "novo cadastro grava hash bcrypt" "$(q "SELECT LEFT(password_hash,4) FROM users WHERE email='hash@empresa.test'")" '$2y$'
check "novo cadastro não grava a senha em texto" "$(q "SELECT COUNT(*) FROM users WHERE password_hash LIKE '%SenhaSegura1%'")" "0"
check "audit_log não contém senhas" "$(q "SELECT COUNT(*) FROM audit_log WHERE detalhe LIKE '%Demo@2026%' OR detalhe LIKE '%SenhaSegura1%'")" "0"

# ------------------------------------------------------------------ A04
sec A04 "IDOR — acessar registros de terceiros"
T4=$(q "SELECT titulo FROM tickets WHERE id=4")
for id in 4 5 6; do
  check "Carlos GET /chamado.php?id=$id (da Mariana) -> 404" "$(code $C /chamado.php?id=$id)" "404"
  check "Carlos GET /chamado-editar.php?id=$id -> 404" "$(code $C /chamado-editar.php?id=$id)" "404"
  check "Carlos GET /chamado-excluir.php?id=$id -> 404" "$(code $C /chamado-excluir.php?id=$id)" "404"
done
check "conteúdo do chamado da Mariana não vaza" "$(body $C '/chamado.php?id=4' | grep -c "$T4")" "0"
check "Carlos POST editar chamado 4 -> 404" "$(postf $C '/chamado-editar.php?id=4' /index.php --data-urlencode 'titulo=INVADIDO' --data-urlencode 'descricao=descricao longa invadida' --data-urlencode categoria=rede --data-urlencode prioridade=alta)" "404"
check "Carlos POST excluir chamado 6 -> 404" "$(postf $C '/chamado-excluir.php?id=6' /index.php)" "404"
check "chamado 4 não foi alterado" "$(q "SELECT titulo FROM tickets WHERE id=4")" "$T4"
check "chamado 6 continua existindo" "$(q "SELECT COUNT(*) FROM tickets WHERE id=6")" "1"
check "Mariana GET chamado 1 (do Carlos) -> 404" "$(code $M /chamado.php?id=1)" "404"
check "id inexistente tem a MESMA resposta (404)" "$(code $C /chamado.php?id=99999)" "404"
for id in 0 -1 abc "1%20OR%201=1" "1;DROP%20TABLE%20tickets" 99999999999 4294967296 1.5 "" "1%00"; do
  check "id inválido '$id' -> 404" "$(code $C "/chamado.php?id=$id")" "404"
done
check "id duplicado id[]=1 -> 404" "$(code $C '/chamado.php?id[]=1')" "404"
check "lista do Carlos não mostra chamados da Mariana" "$(body $C /chamados.php | grep -c -e 'Computador lento' -e 'Troca de mouse')" "0"
check "busca do Carlos por termo da Mariana: 0 resultados" "$(linhas "$(curl -s -G -b $C --data-urlencode 'q=mouse' $B/chamados.php)")" "0"

# ------------------------------------------------------------------ A05
sec A05 "Escalonamento de privilégios"
for extra in "perfil=administrador" "perfil=admin" "role=administrador" "is_admin=1" "perfil[]=administrador"; do
  e=$(echo "$extra" | tr -c 'a-z0-9\n' '_')
  J=$TMP/esc_$e
  t=$(tok $J /register.php)
  curl -s -o /dev/null -c $J -b $J --data-urlencode "csrf=$t" -d "nome=Atacante&email=atk_$e@empresa.test&senha=SenhaSegura1&confirmacao=SenhaSegura1" -d "$extra" $B/register.php
  check "cadastro com '$extra' -> perfil continua funcionario" "$(q "SELECT perfil FROM users WHERE email='atk_$e@empresa.test'")" "funcionario"
done
J=$TMP/atk; login $J atk_perfil_administrador@empresa.test SenhaSegura1 >/dev/null
check "usuário que tentou virar admin: /admin/chamados.php -> 403" "$(code $J /admin/chamados.php)" "403"
check "...e /admin/auditoria.php -> 403" "$(code $J /admin/auditoria.php)" "403"
check "POST /register.php logado não altera nada (redireciona)" "$(postf $J /register.php /index.php -d 'nome=X&email=x@x.com&senha=SenhaSegura1&confirmacao=SenhaSegura1&perfil=administrador')" "303"
check "único administrador continua sendo o Roberto" "$(q "SELECT GROUP_CONCAT(nome) FROM users WHERE perfil='administrador'")" "Roberto"
check "funcionário não altera nada via POST /admin/* com perfil=administrador" "$(postf $J '/admin/chamado.php?id=1' /index.php -d 'perfil=administrador&status=em_atendimento')" "403"

# ------------------------------------------------------------------ A06
sec A06 "Acesso administrativo indevido"
for p in /admin/chamados.php /admin/chamado.php?id=1 /admin/excluir.php?id=1 /admin/auditoria.php; do
  check "Carlos GET $p -> 403" "$(code $C "$p")" "403"
done
check "Carlos POST /admin/chamado.php (token válido) -> 403" "$(postf $C '/admin/chamado.php?id=1' /index.php -d 'status=em_atendimento' --data-urlencode 'resposta=falsa')" "403"
check "chamado 1 continua pendente e sem resposta" "$(q "SELECT CONCAT(status,'|',IFNULL(resposta,'NULL')) FROM tickets WHERE id=1")" "pendente|NULL"
check "Carlos POST /admin/excluir.php (token válido) -> 403" "$(postf $C '/admin/excluir.php?id=1' /index.php)" "403"
check "chamado 1 continua existindo" "$(q "SELECT COUNT(*) FROM tickets WHERE id=1")" "1"
check "Carlos não vê o painel do admin: contadores só dele" "$(body $C /index.php | grep -o 'class="n">[0-9]*' | sed 's/.*>//' | tr '\n' ' ')" "1 1 1 "
check "Roberto (admin) acessa /admin/chamados.php -> 200" "$(code $R /admin/chamados.php)" "200"
check "Roberto GET /chamados.php (área do funcionário) -> 403" "$(code $R /chamados.php)" "403"
check "tentativas negadas ficam na auditoria" "$(q "SELECT COUNT(*)>=5 FROM audit_log WHERE acao='acesso_negado'")" "1"

# ------------------------------------------------------------------ A07
sec A07 "Manipulação de status"
P=$(novo $C "Chamado para teste de status" "Descrição longa o bastante para passar" rede alta)
check "chamado nasce pendente" "$(status $P)" "pendente"
check "Carlos edita enviando status=resolvido -> processa (303)" "$(postf $C "/chamado-editar.php?id=$P" /index.php --data-urlencode 'titulo=Titulo editado' --data-urlencode 'descricao=Descricao editada com tamanho ok' -d categoria=rede -d prioridade=alta -d status=resolvido -d 'resposta=hack')" "303"
check "...mas o campo status foi ignorado" "$(status $P)" "pendente"
check "...e a resposta não foi gravada" "$(q "SELECT IFNULL(resposta,'NULL') FROM tickets WHERE id=$P")" "NULL"
N1=$(novo $C "Criado com status forjado" "Descrição longa o bastante para passar" rede alta)
postf $C /chamado-novo.php /index.php --data-urlencode "titulo=Forjado via POST" --data-urlencode 'descricao=Descrição longa o bastante' -d categoria=rede -d prioridade=alta -d status=resolvido -d user_id=3 -d 'resposta=forjada' >/dev/null
F=$(q "SELECT MAX(id) FROM tickets")
check "criação com status/user_id/resposta forjados: nasce pendente" "$(status $F)" "pendente"
check "...pertence ao Carlos (id 2), não ao 3" "$(q "SELECT user_id FROM tickets WHERE id=$F")" "2"
check "...sem resposta" "$(q "SELECT IFNULL(resposta,'NULL') FROM tickets WHERE id=$F")" "NULL"
check "Carlos POST /admin/chamado.php status=resolvido -> 403" "$(postf $C "/admin/chamado.php?id=$P" /index.php -d status=resolvido)" "403"
check "status do chamado segue pendente" "$(status $P)" "pendente"
check "Mariana tentando mudar status do chamado do Carlos -> 403" "$(postf $M "/admin/chamado.php?id=$P" /index.php -d status=em_atendimento)" "403"
check "formulário do funcionário não oferece campo de status" "$(body $C "/chamado-editar.php?id=$P" | grep -c 'name="status"')" "0"

# ------------------------------------------------------------------ A08
sec A08 "SQL Injection"
J=$TMP/sqli
check "login com ' OR '1'='1 no e-mail -> 401" "$(login $J "' OR '1'='1" x)" "401"
check "login com ' OR '1'='1' -- no e-mail -> 401" "$(login $J "carlos@empresa.test' -- " x)" "401"
check "login com senha ' OR '1'='1 -> 401" "$(login $J carlos@empresa.test "' OR '1'='1")" "401"
check "login com admin'-- -> 401" "$(login $J "admin'--" "x")" "401"
check "sem sessão após as injeções" "$(code $J /index.php)" "303"
PAY="'); DROP TABLE tickets; --"
S1=$(novo $C "$PAY" "Descrição com ' OR 1=1; DELETE FROM users; -- fim" outros baixa)
check "título com SQL é gravado como TEXTO" "$(q "SELECT titulo FROM tickets WHERE id=$S1")" "$PAY"
check "tabela tickets continua existindo" "$(q "SELECT COUNT(*)>0 FROM tickets")" "1"
check "tabela users intacta (3 do seed + cadastros dos testes)" "$(q "SELECT COUNT(*)>=3 FROM users")" "1"
check "busca ' OR 1=1 -- retorna 0 (não todos)" "$(linhas "$(curl -s -G -b $C --data-urlencode "q=' OR 1=1 -- " $B/chamados.php)")" "0"
check "busca %' OR '%'=' retorna 0" "$(linhas "$(curl -s -G -b $C --data-urlencode "q=%' OR '%'='" $B/chamados.php)")" "0"
check "busca '%' é literal (não vira curinga) -> 0" "$(linhas "$(curl -s -G -b $C --data-urlencode 'q=%' $B/chamados.php)")" "0"
check "busca '_' é literal -> 0" "$(linhas "$(curl -s -G -b $C --data-urlencode 'q=_' $B/chamados.php)")" "0"
check "busca normal funciona (Impressora -> 1)" "$(linhas "$(curl -s -G -b $C --data-urlencode 'q=Impressora' $B/chamados.php)")" "1"
check "status=pendente' OR '1'='1 é descartado, lista normal" "$(curl -s -o /dev/null -w '%{http_code}' -G -b $C --data-urlencode "status=pendente' OR '1'='1" $B/chamados.php)" "200"
check "admin: busca com injeção -> 0" "$(linhas "$(curl -s -G -b $R --data-urlencode "q=') UNION SELECT 1,2,3,4,5,6 -- " $B/admin/chamados.php | sed 's#/admin/chamado.php#/chamado.php#g')")" "0"
check "e-mail de cadastro com SQL é rejeitado (422)" "$(curl -s -o /dev/null -w '%{http_code}' -c $J -b $J --data-urlencode "csrf=$(tok $J /register.php)" --data-urlencode "email=a'; DROP TABLE users;--@x.com" -d 'nome=x1&senha=SenhaSegura1&confirmacao=SenhaSegura1' $B/register.php)" "422"

# ------------------------------------------------------------------ A09
sec A09 "Cross-Site Scripting (XSS)"
X1='<script>alert(1)</script>'
X2='"><img src=x onerror=alert(1)>'
XS=$(novo $C "$X1" "Texto com $X2 e <svg onload=alert(2)>" software media)
for onde in "/chamado.php?id=$XS" /chamados.php /index.php; do
  H=$(body $C "$onde")
  lacks   "$onde: <script> não é emitido cru" "$H" '<script>alert(1)'
  lacks   "$onde: <img onerror> não é emitido cru" "$H" '<img src=x'
  lacks   "$onde: <svg onload> não é emitido cru" "$H" '<svg onload'
done
contains "título aparece ESCAPADO" "$(body $C "/chamado.php?id=$XS")" '&lt;script&gt;alert(1)&lt;/script&gt;'
contains "aspas escapadas na descrição" "$(body $C "/chamado.php?id=$XS")" '&quot;&gt;&lt;img'
H=$(body $R "/admin/chamado.php?id=$XS")
lacks "visão do ADMIN também escapa (script)" "$H" '<script>alert(1)'
contains "visão do ADMIN mostra o texto escapado" "$H" '&lt;script&gt;'
lacks "lista do ADMIN escapa" "$(body $R /admin/chamados.php)" '<script>alert(1)'
postf $R "/admin/chamado.php?id=$XS" /index.php -d status=em_atendimento --data-urlencode 'resposta=<script>alert(3)</script>' >/dev/null
lacks "resposta do admin escapada p/ o funcionário" "$(body $C "/chamado.php?id=$XS")" '<script>alert(3)'
J=$TMP/xss; t=$(tok $J /register.php)
curl -s -o /dev/null -c $J -b $J --data-urlencode "csrf=$t" --data-urlencode 'nome=<b onmouseover=alert(9)>Xis</b>' -d 'email=xss@empresa.test&senha=SenhaSegura1&confirmacao=SenhaSegura1' $B/register.php
login $J xss@empresa.test SenhaSegura1 >/dev/null
lacks "nome do usuário escapado no cabeçalho" "$(body $J /index.php)" '<b onmouseover'
lacks "e-mail refletido no formulário de login é escapado" "$(curl -s --data-urlencode "csrf=$(tok $TMP/z /login.php)" -b $TMP/z -c $TMP/z --data-urlencode 'email="><script>alert(7)</script>' -d 'senha=x' $B/login.php)" '"><script>alert(7)'
CSP=$(curl -sI $B/login.php | tr -d '\r' | grep -i '^content-security-policy')
contains "CSP só aceita scripts do próprio site (script-src 'self')" "$CSP" "script-src 'self'"
contains "CSP restringe default-src a 'self'" "$CSP" "default-src 'self'"
lacks "CSP não libera scripts/estilos embutidos (sem 'unsafe-inline')" "$CSP" "unsafe-inline"
lacks "CSP não libera eval (sem 'unsafe-eval')" "$CSP" "unsafe-eval"
check "nenhuma página tem <script> embutido (todo script tem src=)" "$(for p in /login.php /register.php; do curl -s $B$p; done | grep -o '<script[^>]*>' | grep -vc 'src="/js/app.js"')" "0"
check "nenhuma página usa atributo style= ou onclick= (bloqueados pela CSP)" "$(for p in /login.php /register.php; do curl -s $B$p; done | grep -ciE ' style=| on[a-z]+=')" "0"
check "/js/app.js é servido (200)" "$(anon /js/app.js)" "200"
check "o único JavaScript não usa eval/innerHTML/document.write" "$(curl -s $B/js/app.js | grep -ciE 'eval\(|innerHTML|document\.write|new Function')" "0"
check "login tem botão mostrar/ocultar senha" "$(curl -s $B/login.php | grep -c 'class="ver-senha" data-alvo="senha"')" "1"
check "cadastro tem botão mostrar/ocultar nos 2 campos de senha" "$(curl -s $B/register.php | grep -o 'class="ver-senha"' | wc -l)" "2"
check "campo de senha continua type=password por padrão (sem JS)" "$(curl -s $B/login.php | grep -c 'type="password" id="senha"')" "1"

# ------------------------------------------------------------------ A10
sec A10 "CSRF"
P2=$(novo $C "Chamado para teste de CSRF" "Descrição longa o bastante para passar" rede alta)
N=$(total)
check "POST /chamado-novo.php sem token -> 403" "$(postn $C /chamado-novo.php -d 'titulo=CSRF criado' -d 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "403"
check "POST /chamado-novo.php com token errado -> 403" "$(postbad $C /chamado-novo.php -d 'titulo=CSRF criado' -d 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "403"
check "nenhum chamado criado" "$(total)" "$N"
check "POST editar sem token -> 403" "$(postn $C "/chamado-editar.php?id=$P2" -d 'titulo=ALTERADO' -d 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "403"
check "...chamado não mudou" "$(q "SELECT titulo FROM tickets WHERE id=$P2")" "Chamado para teste de CSRF"
check "POST excluir sem token -> 403" "$(postn $C "/chamado-excluir.php?id=$P2")" "403"
check "...chamado continua existindo" "$(q "SELECT COUNT(*) FROM tickets WHERE id=$P2")" "1"
check "POST /admin/chamado.php (admin) sem token -> 403" "$(postn $R "/admin/chamado.php?id=$P2" -d status=em_atendimento)" "403"
check "POST /admin/excluir.php (admin) sem token -> 403" "$(postn $R "/admin/excluir.php?id=$P2")" "403"
check "...status e existência intactos" "$(status $P2)" "pendente"
check "POST /admin/chamado.php com token errado -> 403" "$(postbad $R "/admin/chamado.php?id=$P2" -d status=em_atendimento)" "403"
check "POST /logout.php sem token -> 403 (sessão continua)" "$(postn $C /logout.php)" "403"
check "...Carlos continua logado" "$(code $C /index.php)" "200"
check "GET /logout.php -> 405 (logout não é um link)" "$(code $C /logout.php)" "405"
check "login sem token -> 403" "$(curl -s -o /dev/null -w '%{http_code}' -d 'email=carlos@empresa.test&senha=Demo@2026' $B/login.php)" "403"
check "cadastro sem token -> 403" "$(curl -s -o /dev/null -w '%{http_code}' -d 'nome=Sem Token&email=semtoken@empresa.test&senha=SenhaSegura1&confirmacao=SenhaSegura1' $B/register.php)" "403"
check "...nenhum usuário criado" "$(q "SELECT COUNT(*) FROM users WHERE email='semtoken@empresa.test'")" "0"
TC=$(tok $C /index.php); TM=$(tok $M /index.php)
check "token de OUTRA sessão não vale (Mariana usa token do Carlos) -> 403" "$(curl -s -o /dev/null -w '%{http_code}' -b $M -c $M --data-urlencode "csrf=$TC" -d 'titulo=roubado' -d 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta $B/chamado-novo.php)" "403"
check "GET /chamado-excluir.php?id=$P2 NÃO exclui (só mostra confirmação)" "$(code $C "/chamado-excluir.php?id=$P2")" "200"
check "...chamado continua existindo" "$(q "SELECT COUNT(*) FROM tickets WHERE id=$P2")" "1"
J=$TMP/rot; rm -f $J; ANTES=$(tok $J /login.php)
curl -s -o /dev/null -c $J -b $J --data-urlencode "csrf=$ANTES" -d 'email=carlos@empresa.test&senha=Demo@2026' $B/login.php
check "token CSRF é renovado no login" "$([ "$ANTES" != "$(tok $J /index.php)" ] && echo diferente)" "diferente"

# ------------------------------------------------------------------ A11
sec A11 "Restrição de edição (chamado em atendimento/resolvido)"
for id in 2 3; do
  st=$(status $id); T=$(q "SELECT titulo FROM tickets WHERE id=$id")
  check "chamado $id ($st): GET editar -> 403" "$(code $C "/chamado-editar.php?id=$id")" "403"
  check "chamado $id ($st): POST editar -> 403" "$(postf $C "/chamado-editar.php?id=$id" /index.php --data-urlencode 'titulo=ALTERADO' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "403"
  check "chamado $id ($st): GET excluir -> 403" "$(code $C "/chamado-excluir.php?id=$id")" "403"
  check "chamado $id ($st): POST excluir -> 403" "$(postf $C "/chamado-excluir.php?id=$id" /index.php)" "403"
  check "chamado $id continua igual e existente" "$(q "SELECT CONCAT(titulo,'|',status) FROM tickets WHERE id=$id")" "$T|$st"
  check "chamado $id: página só de consulta (sem botão Editar)" "$(body $C "/chamado.php?id=$id" | grep -c 'chamado-editar.php')" "0"
done
check "chamado em atendimento ainda pode ser CONSULTADO" "$(code $C /chamado.php?id=2)" "200"
check "funcionário vê a resposta do administrador" "$(body $C /chamado.php?id=3 | grep -c 'Instalado e testado')" "1"
check "chamado PENDENTE: editar funciona (303)" "$(postf $C "/chamado-editar.php?id=$P2" /index.php --data-urlencode 'titulo=Editado com sucesso' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=hardware -d prioridade=baixa)" "303"
check "...e foi gravado" "$(q "SELECT CONCAT(titulo,'|',categoria,'|',prioridade) FROM tickets WHERE id=$P2")" "Editado com sucesso|hardware|baixa"
check "salvar sem mudar nada também funciona (303)" "$(postf $C "/chamado-editar.php?id=$P2" /index.php --data-urlencode 'titulo=Editado com sucesso' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=hardware -d prioridade=baixa)" "303"
# admin passa o chamado para "em atendimento" -> o funcionário perde o direito de editar/excluir
postf $R "/admin/chamado.php?id=$P2" /index.php -d status=em_atendimento >/dev/null
check "após o admin mudar status: Carlos não edita mais (403)" "$(postf $C "/chamado-editar.php?id=$P2" /index.php --data-urlencode 'titulo=Tarde demais' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "403"
check "...nem exclui (403)" "$(postf $C "/chamado-excluir.php?id=$P2" /index.php)" "403"
D=$(novo $C "Chamado para excluir" "Descrição longa o bastante para passar")
check "chamado pendente: excluir funciona (303)" "$(postf $C "/chamado-excluir.php?id=$D" /index.php)" "303"
check "...e sumiu do banco" "$(q "SELECT COUNT(*) FROM tickets WHERE id=$D")" "0"

# ------------------------------------------------------------------ A12
sec A12 "Encerramento da sessão"
J=$TMP/sess; login $J carlos@empresa.test >/dev/null
OLD=$(awk '/CHAMADOSID/{print $7}' $J)
check "logado: /index.php -> 200" "$(code $J /index.php)" "200"
t=$(tok $J /index.php)
HDR=$(curl -si -c $J -b $J --data-urlencode "csrf=$t" $B/logout.php | tr -d '\r')
contains "logout responde redirecionando para o login" "$HDR" "Location: /login.php"
NOVO=$(grep -i '^set-cookie: CHAMADOSID' <<<"$HDR" | sed 's/.*CHAMADOSID=//;s/;.*//')
check "logout entrega ao navegador um ID NOVO (o autenticado deixa de ser usado)" "$([ -n "$NOVO" ] && [ "$NOVO" != "$OLD" ] && echo novo)" "novo"
check "cookie da jar depois do logout -> /index.php -> 303" "$(code $J /index.php)" "303"
check "REUSAR o ID de sessão antigo -> 303 (sessão invalidada no servidor)" "$(curl -s -o /dev/null -w '%{http_code}' -H "Cookie: CHAMADOSID=$OLD" $B/index.php)" "303"
check "...e áreas privadas também (/chamados.php)" "$(curl -s -o /dev/null -w '%{http_code}' -H "Cookie: CHAMADOSID=$OLD" $B/chamados.php)" "303"
check "...e nem um POST com o ID antigo grava algo" "$(curl -s -o /dev/null -w '%{http_code}' -H "Cookie: CHAMADOSID=$OLD" -d 'titulo=pos logout&descricao=descricao longa o bastante&categoria=rede&prioridade=alta' $B/chamado-novo.php)" "303"
check "auditoria registra o logout" "$(q "SELECT COUNT(*)>=1 FROM audit_log WHERE acao='logout'")" "1"

# ------------------------------------------------------------------ extras
sec E01 "Fluxo de status (RF04) e resposta do administrador"
F1=$(novo $C "Fluxo completo" "Descrição longa o bastante para passar" hardware alta)
check "pular pendente -> resolvido é recusado (422)" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=resolvido)" "422"
check "...status continua pendente" "$(status $F1)" "pendente"
check "status inválido (xyz) -> 422" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=xyz)" "422"
check "status como array -> 422 sem erro 500" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d 'status[]=resolvido')" "422"
check "pendente -> em_atendimento com resposta (303)" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=em_atendimento --data-urlencode 'resposta=Estamos analisando.')" "303"
check "...status gravado" "$(status $F1)" "em_atendimento"
contains "funcionário vê a resposta" "$(body $C "/chamado.php?id=$F1")" "Estamos analisando."
check "voltar em_atendimento -> pendente é recusado (422)" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=pendente)" "422"
check "em_atendimento -> resolvido (303)" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=resolvido --data-urlencode 'resposta=Resolvido: trocamos a peça.')" "303"
check "resolvido -> em_atendimento é recusado (422)" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=em_atendimento)" "422"
check "resposta com mais de 5000 caracteres -> 422" "$(postf $R "/admin/chamado.php?id=$F1" /index.php -d status=resolvido --data-urlencode "resposta=$(head -c 5001 /dev/zero | tr '\0' 'a')")" "422"
check "estado final" "$(q "SELECT CONCAT(status,'|',resposta) FROM tickets WHERE id=$F1")" "resolvido|Resolvido: trocamos a peça."
check "admin vê o autor do chamado" "$(body $R "/admin/chamado.php?id=$F1" | grep -c 'carlos@empresa.test')" "1"
check "admin exclui QUALQUER chamado (303)" "$(postf $R "/admin/excluir.php?id=$F1" /index.php)" "303"
check "...removido" "$(q "SELECT COUNT(*) FROM tickets WHERE id=$F1")" "0"
check "admin GET chamado inexistente -> 404" "$(code $R /admin/chamado.php?id=99999)" "404"

sec E02 "Painel (RF05) calculado no banco e respeitando o perfil"
cont() { body "$1" /index.php | grep -o 'class="n">[0-9]*' | sed 's/.*>//' | tr '\n' ' '; }
dbc()  { echo "$(q "SELECT COUNT(*) FROM tickets $1 AND status='pendente'") $(q "SELECT COUNT(*) FROM tickets $1 AND status='em_atendimento'") $(q "SELECT COUNT(*) FROM tickets $1 AND status='resolvido'") "; }
check "contadores do Carlos = banco (user_id=2)" "$(cont $C)" "$(dbc 'WHERE user_id=2')"
check "contadores da Mariana = banco (user_id=3)" "$(cont $M)" "$(dbc 'WHERE user_id=3')"
check "contadores do admin = banco (todos)" "$(cont $R)" "$(dbc 'WHERE 1=1')"
A=$(cont $C); novo $C "Mais um" "Descrição longa o bastante para passar" >/dev/null
check "contador muda ao abrir chamado" "$(cont $C)" "$(dbc 'WHERE user_id=2')"
check "...e o da Mariana não" "$(cont $M)" "$(dbc 'WHERE user_id=3')"
check "painel do admin mostra o AUTOR" "$(body $R /index.php | grep -c '<th>Autor</th>')" "1"
check "painel do funcionário não tem coluna Autor" "$(body $C /index.php | grep -c '<th>Autor</th>')" "0"

sec E03 "Validação no servidor (RS09)"
ntk=$(total)
v() { postf $C /chamado-novo.php /index.php "$@"; }
check "título vazio -> 422" "$(v -d 'titulo=' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "422"
check "título só com espaços -> 422" "$(v --data-urlencode 'titulo=     ' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "422"
check "título curto (2) -> 422" "$(v -d 'titulo=ab' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "422"
check "título com 151 caracteres -> 422" "$(v --data-urlencode "titulo=$(head -c 151 /dev/zero | tr '\0' 'a')" --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=alta)" "422"
check "descrição curta -> 422" "$(v -d 'titulo=Titulo ok' -d 'descricao=curta' -d categoria=rede -d prioridade=alta)" "422"
check "descrição > 5000 -> 422" "$(v -d 'titulo=Titulo ok' --data-urlencode "descricao=$(head -c 5001 /dev/zero | tr '\0' 'a')" -d categoria=rede -d prioridade=alta)" "422"
check "categoria inválida -> 422" "$(v -d 'titulo=Titulo ok' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=xyz -d prioridade=alta)" "422"
check "prioridade inválida -> 422" "$(v -d 'titulo=Titulo ok' --data-urlencode 'descricao=descricao longa o bastante' -d categoria=rede -d prioridade=urgente)" "422"
check "campos como array -> 422 sem erro 500" "$(v -d 'titulo[]=x' -d 'descricao[]=y' -d 'categoria[]=rede' -d 'prioridade[]=alta')" "422"
check "nenhum chamado inválido foi gravado" "$(total)" "$ntk"
check "formulário preenchido é mantido após erro" "$(curl -s -b $C -c $C --data-urlencode "csrf=$(tok $C /index.php)" --data-urlencode 'titulo=Mantido no form' -d 'descricao=x' -d categoria=rede -d prioridade=alta $B/chamado-novo.php | grep -c 'value="Mantido no form"')" "1"
r() { J=$TMP/reg; t=$(tok $J /register.php); curl -s -o /dev/null -w '%{http_code}' -c $J -b $J --data-urlencode "csrf=$t" "$@" $B/register.php; }
check "cadastro: nome vazio -> 422" "$(r -d 'nome=' -d 'email=a1@empresa.test' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura1')" "422"
check "cadastro: e-mail inválido -> 422" "$(r -d 'nome=Fulano' -d 'email=nao-e-email' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura1')" "422"
check "cadastro: senha curta -> 422" "$(r -d 'nome=Fulano' -d 'email=a2@empresa.test' -d 'senha=abc123' -d 'confirmacao=abc123')" "422"
check "cadastro: senha sem número -> 422" "$(r -d 'nome=Fulano' -d 'email=a3@empresa.test' -d 'senha=somenteletras' -d 'confirmacao=somenteletras')" "422"
check "cadastro: senha sem letra -> 422" "$(r -d 'nome=Fulano' -d 'email=a4@empresa.test' -d 'senha=1234567890' -d 'confirmacao=1234567890')" "422"
check "cadastro: confirmação diferente -> 422" "$(r -d 'nome=Fulano' -d 'email=a5@empresa.test' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura2')" "422"
check "cadastro: senha com 73 bytes -> 422" "$(r -d 'nome=Fulano' -d 'email=a6@empresa.test' --data-urlencode "senha=$(head -c 71 /dev/zero | tr '\0' 'a')12" --data-urlencode "confirmacao=$(head -c 71 /dev/zero | tr '\0' 'a')12")" "422"
check "cadastro: e-mail duplicado -> 422" "$(r -d 'nome=Fulano' -d 'email=carlos@empresa.test' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura1')" "422"
check "cadastro: e-mail duplicado em MAIÚSCULAS -> 422" "$(r -d 'nome=Fulano' -d 'email=CARLOS@EMPRESA.TEST' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura1')" "422"
check "cadastro: nenhum usuário inválido gravado" "$(q "SELECT COUNT(*) FROM users WHERE email IN ('a1@empresa.test','a2@empresa.test','a3@empresa.test','a4@empresa.test','a5@empresa.test','a6@empresa.test','nao-e-email')")" "0"
check "cadastro válido -> 303" "$(r -d 'nome=Fulano de Tal' -d 'email=FULANO@Empresa.Test' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura1')" "303"
check "e-mail é normalizado para minúsculas" "$(q "SELECT email FROM users WHERE nome='Fulano de Tal'")" "fulano@empresa.test"
check "login com e-mail em maiúsculas funciona" "$(login $TMP/up FULANO@EMPRESA.TEST SenhaSegura1)" "303"

sec E04 "Bloqueio temporário após logins inválidos"
J=$TMP/lock; r -d 'nome=Lock Teste' -d 'email=lock@empresa.test' -d 'senha=SenhaSegura1' -d 'confirmacao=SenhaSegura1' >/dev/null
for i in 1 2 3 4 5; do login $J lock@empresa.test errada$i >/dev/null; done
check "após 5 falhas, a conta fica bloqueada (locked_until preenchido)" "$(q "SELECT locked_until IS NOT NULL FROM users WHERE email='lock@empresa.test'")" "1"
check "senha CORRETA durante o bloqueio -> 401" "$(login $J lock@empresa.test SenhaSegura1)" "401"
check "bloqueio registrado na auditoria" "$(q "SELECT COUNT(*)>=1 FROM audit_log WHERE acao='login_bloqueado'")" "1"
mediana() { # e-mail -> mediana (s) de 5 logins inválidos; mede o tempo de resposta
  local ts=() i J2=$TMP/tm
  for i in 1 2 3 4 5; do rm -f $J2; local t; t=$(tok $J2 /login.php)
    ts+=($(curl -s -o /dev/null -w '%{time_total}' -c $J2 -b $J2 --data-urlencode "csrf=$t" --data-urlencode "email=$1" -d 'senha=errada12345' $B/login.php)); done
  printf '%s\n' "${ts[@]}" | sort -n | sed -n 3p
}
TL=$(mediana lock@empresa.test); TU=$(mediana ninguem@empresa.test)
check "conta bloqueada NÃO responde mais rápido que e-mail inexistente (sem vazamento por tempo: $TL s x $TU s)" "$(awk -v a="$TL" -v b="$TU" 'BEGIN{print (a >= 0.5*b) ? "ok" : "vazando"}')" "ok"
check "outra conta não é afetada" "$(login $J mariana@empresa.test)" "303"
q "UPDATE users SET locked_until = NOW() - INTERVAL 1 MINUTE WHERE email='lock@empresa.test'" >/dev/null
check "passado o prazo, login correto funciona (303)" "$(login $J lock@empresa.test SenhaSegura1)" "303"
check "...e zera o contador/bloqueio" "$(q "SELECT CONCAT(failed_attempts,'|',IFNULL(locked_until,'NULL')) FROM users WHERE email='lock@empresa.test'")" "0|NULL"

sec E05 "Expiração da sessão por inatividade"
J=$TMP/idle; rm -f $J; t=$(curl -s -c $J -b $J $B2/login.php | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -o /dev/null -c $J -b $J --data-urlencode "csrf=$t" -d 'email=carlos@empresa.test&senha=Demo@2026' $B2/login.php
check "logado no servidor com limite de 2 s: 200" "$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J $B2/index.php)" "200"
sleep 3.2
check "após 3 s parado: sessão expirada -> 303 login" "$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J $B2/index.php)" "303"
contains "mensagem de expiração é mostrada" "$(curl -s -b $J -c $J $B2/login.php)" "expirou por inatividade"

sec E06 "Busca, filtros e paginação"
for i in $(seq 1 12); do novo $M "Paginacao $i" "Descrição longa o bastante para passar" >/dev/null; done
check "página 1 tem 10 linhas" "$(linhas "$(body $M /chamados.php)")" "10"
check "página 2 tem o resto (5)" "$(linhas "$(body $M '/chamados.php?pagina=2')")" "5"
check "busca 'Paginacao' página 2 -> 2" "$(linhas "$(body $M '/chamados.php?q=Paginacao&pagina=2')")" "2"
check "pagina=abc cai na página 1" "$(linhas "$(body $M '/chamados.php?pagina=abc')")" "10"
check "pagina=9999 -> 200 sem linhas" "$(code $M '/chamados.php?pagina=9999')" "200"
check "pagina=-1 não gera erro" "$(code $M '/chamados.php?pagina=-1')" "200"
check "filtro status=resolvido da Mariana -> 0" "$(linhas "$(body $M '/chamados.php?status=resolvido')")" "0"
check "filtro status=em_atendimento da Mariana -> 1" "$(linhas "$(body $M '/chamados.php?status=em_atendimento')")" "1"
check "filtro prioridade=alta funciona" "$(linhas "$(body $M '/chamados.php?prioridade=alta')")" "$(q "SELECT COUNT(*) FROM tickets WHERE user_id=3 AND prioridade='alta'")"
check "filtro inválido é ignorado (200)" "$(code $M '/chamados.php?status=xyz&prioridade=%27')" "200"
check "admin busca por nome do autor (Mariana)" "$(body $R '/admin/chamados.php?q=Mariana' | grep -c 'href="/admin/chamado.php?id=')" "10"
check "admin vê chamados de todos (total da lista = total do banco)" "$(body $R /admin/chamados.php | grep -o '[0-9]* chamado(s) encontrado' | grep -o '^[0-9]*')" "$(total)"

sec E06b "Botões Editar/Excluir na lista (conveniência — o servidor confere de novo)"
LC=$(body $C /chamados.php)
check "chamado pendente (1) mostra Editar e Excluir" "$(grep -c -e 'href="/chamado-editar.php?id=1"' -e 'href="/chamado-excluir.php?id=1"' <<<"$LC")" "2"
check "chamado em atendimento (2) NÃO mostra Editar/Excluir" "$(grep -c -e 'chamado-editar.php?id=2"' -e 'chamado-excluir.php?id=2"' <<<"$LC")" "0"
check "chamado resolvido (3) NÃO mostra Editar/Excluir" "$(grep -c -e 'chamado-editar.php?id=3"' -e 'chamado-excluir.php?id=3"' <<<"$LC")" "0"
check "chamado não pendente mostra 'somente consulta'" "$(grep -c 'somente consulta' <<<"$LC")" "$(q "SELECT COUNT(*) FROM tickets WHERE user_id=2 AND status<>'pendente'")"
check "admin: lista tem botão Excluir em cada linha da página" "$(body $R /admin/chamados.php | grep -c 'href="/admin/excluir.php?id=')" "10"
check "detalhe do chamado explica a regra ao funcionário" "$(body $C /chamado.php?id=2 | grep -c 'Quem altera o status e responde é o administrador')" "1"
check "detalhe mostra a linha do tempo de status" "$(body $C /chamado.php?id=2 | grep -c 'class="stepper"')" "1"

sec E07 "Auditoria"
check "admin acessa /admin/auditoria.php -> 200" "$(code $R /admin/auditoria.php)" "200"
contains "auditoria lista ações (login)" "$(body $R /admin/auditoria.php)" "login"
check "funcionário -> 403" "$(code $C /admin/auditoria.php)" "403"
check "ações principais registradas" "$(q "SELECT COUNT(DISTINCT acao) FROM audit_log WHERE acao IN ('login','login_falhou','logout','cadastro','chamado_criado','chamado_editado','chamado_excluido','chamado_atualizado','chamado_excluido_admin','acesso_negado')")" "10"

sec E08 "Cabeçalhos, cookies e exposição de arquivos"
H=$(curl -sI $B/login.php | tr -d '\r')
contains "X-Frame-Options: DENY" "$H" "X-Frame-Options: DENY"
contains "X-Content-Type-Options: nosniff" "$H" "X-Content-Type-Options: nosniff"
contains "Referrer-Policy: no-referrer" "$H" "Referrer-Policy: no-referrer"
contains "Cache-Control: no-store" "$H" "no-store"
lacks "sem X-Powered-By" "$H" "X-Powered-By"
SC=$(curl -si $B/login.php | tr -d '\r' | grep -i '^set-cookie')
contains "cookie de sessão HttpOnly" "$SC" "HttpOnly"
contains "cookie de sessão SameSite=Lax" "$SC" "SameSite=Lax"
check "GET /.env -> 404" "$(anon /.env)" "404"
check "GET /src/config.php -> 404 (fora do document root)" "$(anon /src/config.php)" "404"
check "GET /scripts/seed.php -> 404 (script de init fora do document root)" "$(anon /scripts/seed.php)" "404"
check "GET /database/schema.sql -> 404" "$(anon /database/schema.sql)" "404"
check "path traversal /../.env não vaza DB_PASS" "$(curl -s --path-as-is $B/../.env | grep -c DB_PASS)" "0"
check ".env está no .gitignore" "$(grep -c '^\.env$' .gitignore)" "1"
check "nenhum arquivo .env versionado no Git" "$(git ls-files 2>/dev/null | grep -c '^\.env$')" "0"
check "a seed recusa rodar duas vezes" "$(php scripts/seed.php --demo >/dev/null 2>&1; echo $?)" "1"
J=$TMP/fix; rm -f $J
check "fixação: ID escolhido pelo atacante é descartado no login" "$(
  t=$(curl -s -H 'Cookie: CHAMADOSID=idfixadopeloatacante1234567' -c $J $B/login.php | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -H 'Cookie: CHAMADOSID=idfixadopeloatacante1234567' -c $J -b $J --data-urlencode "csrf=$t" -d 'email=carlos@empresa.test&senha=Demo@2026' $B/login.php
  curl -s -o /dev/null -w '%{http_code}' -H 'Cookie: CHAMADOSID=idfixadopeloatacante1234567' $B/index.php)" "303"
check "ID de sessão muda no login" "$(a=$(grep CHAMADOSID $J | awk '{print $7}'); [ -n "$a" ] && [ "$a" != "idfixadopeloatacante1234567" ] && echo mudou)" "mudou"

sec E09 "Integridade no próprio banco (defesa em profundidade)"
check "UNIQUE(email) barra duplicata direta" "$(qerr "INSERT INTO users(nome,email,password_hash) VALUES('x','carlos@empresa.test','h')" | grep -o 'ERROR 1062')" "ERROR 1062"
check "CHECK barra título só com espaços" "$(qerr "INSERT INTO tickets(user_id,titulo,descricao,categoria) VALUES(2,'  ','d','rede')" | grep -o 'ERROR 4025')" "ERROR 4025"
check "ENUM barra categoria inválida" "$(qerr "INSERT INTO tickets(user_id,titulo,descricao,categoria) VALUES(2,'t','d','xyz')" | grep -o 'ERROR 1265')" "ERROR 1265"
check "FK barra chamado de usuário inexistente" "$(qerr "INSERT INTO tickets(user_id,titulo,descricao,categoria) VALUES(9999,'t','d','rede')" | grep -o 'ERROR 1452')" "ERROR 1452"
check "FK RESTRICT barra apagar usuário com chamados" "$(qerr "DELETE FROM users WHERE id=2" | grep -o 'ERROR 1451')" "ERROR 1451"
check "DEFAULT: perfil nasce 'funcionario'" "$(q "INSERT INTO users(nome,email,password_hash) VALUES('def','def@empresa.test','h'); SELECT perfil FROM users WHERE email='def@empresa.test'")" "funcionario"

sec E10 "Saúde do servidor durante os testes"
check "nenhum HTTP 500" "$(grep -c '\[500\]' "$LOG")" "0"
check "nenhum Warning/Notice/Fatal/Deprecated no log" "$(grep -ciE 'warning|notice|fatal|deprecated' "$LOG")" "0"

# ------------------------------------------------------------------ resumo
echo
echo "================ RESUMO POR ITEM DA CHECKLIST (seção 8 da atividade) ================"
for s in A01 A02 A03 A04 A05 A06 A07 A08 A09 A10 A11 A12; do
  if [ "${SF[$s]}" == "0" ]; then r="APROVADO"; else r="FALHOU"; fi
  printf "  %s  %-9s (%s verificações ok, %s falharam)\n" "$s" "$r" "${SP[$s]}" "${SF[$s]}"
done
echo "====================================================================================="
echo "TOTAL: $PASS verificações passaram, $FAIL falharam."
[ "$FAIL" == "0" ]
