<?php
declare(strict_types=1);

/**
 * Script de inicialização: cria o administrador (Roberto), dois funcionários (Carlos e Mariana)
 * e chamados de exemplo. Todos os dados são FICTÍCIOS (@empresa.test).
 *
 * Uso (somente linha de comando):
 *   php scripts/seed.php            -> gera senhas ALEATÓRIAS e as mostra uma única vez
 *   php scripts/seed.php --demo     -> usa a senha fixa de demonstração "Demo@2026" (só para ambiente local)
 *
 * Segurança:
 *  - Recusa rodar pelo navegador (o administrador só pode nascer aqui — RF01/RS10).
 *  - Recusa rodar se já existir qualquer usuário (não sobrescreve nem duplica o admin).
 *  - Grava apenas password_hash(); a senha em texto puro existe só na memória deste script.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script só pode ser executado pela linha de comando.\n");
}

require __DIR__ . '/../src/config.php';

$demo = in_array('--demo', $argv, true);
$pdo  = pdo();

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    fwrite(STDERR, "O banco já possui usuários. Para recomeçar: DROP DATABASE chamados; e importe o schema.sql de novo.\n");
    exit(1);
}

function gerar_senha(): string
{
    return substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14);
}

$usuarios = [
    ['Roberto',  'roberto@empresa.test',  'administrador'],
    ['Carlos',   'carlos@empresa.test',   'funcionario'],
    ['Mariana',  'mariana@empresa.test',  'funcionario'],
];

$pdo->beginTransaction();
$ins = $pdo->prepare('INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, ?)');
$ids = [];
$senhas = [];
foreach ($usuarios as [$nome, $email, $perfil]) {
    $senha = $demo ? 'Demo@2026' : gerar_senha();
    $ins->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil]);
    $ids[$nome]    = (int) $pdo->lastInsertId();
    $senhas[$nome] = $senha;
}

// Chamados distintos para Carlos e Mariana (necessário para o teste de IDOR).
$chamados = [
    ['Carlos',  'Impressora indisponível',        'A impressora do 2º andar não responde desde cedo.',                'hardware', 'alta',  'pendente',       null],
    ['Carlos',  'Falha de conexão',               'A rede cai a cada 10 minutos na sala de reunião.',                 'rede',     'media', 'em_atendimento', 'Estamos verificando o roteador da sala.'],
    ['Carlos',  'Instalação de software',         'Preciso do editor de planilhas instalado no meu notebook.',        'software', 'baixa', 'resolvido',      'Instalado e testado. Qualquer coisa, reabra um chamado.'],
    ['Mariana', 'Computador lento',               'O computador demora muito para ligar e travar ao abrir o e-mail.', 'hardware', 'media', 'pendente',       null],
    ['Mariana', 'Sem acesso à pasta compartilhada','Aparece "acesso negado" ao abrir a pasta do financeiro.',         'software', 'alta',  'em_atendimento', 'Pedimos a liberação ao responsável da pasta.'],
    ['Mariana', 'Troca de mouse',                 'O mouse falha ao clicar; pode ser trocado?',                       'outros',   'baixa', 'pendente',       null],
];
$insT = $pdo->prepare(
    'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta) VALUES (?, ?, ?, ?, ?, ?, ?)'
);
foreach ($chamados as [$dono, $titulo, $desc, $cat, $prio, $status, $resp]) {
    $insT->execute([$ids[$dono], $titulo, $desc, $cat, $prio, $status, $resp]);
}
$pdo->commit();

echo "Banco inicializado.\n\n";
echo "Usuário    E-mail                     Senha\n";
foreach ($usuarios as [$nome, $email]) {
    printf("%-10s %-26s %s\n", $nome, $email, $senhas[$nome]);
}
echo $demo
    ? "\n(modo --demo: senha fixa, use apenas em ambiente local)\n"
    : "\nAnote as senhas agora: elas não ficam gravadas em lugar nenhum (só o hash).\n";
