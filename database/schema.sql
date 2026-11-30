-- Sistema Seguro de Chamados — criação do banco
-- Importe em um servidor MySQL 8 / MariaDB 10.5+ (banco vazio). Para recomeçar: DROP DATABASE chamados;
-- A linha abaixo evita texto com acento "embaralhado" quando o cliente SQL não usa UTF-8.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS chamados
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chamados;

-- ---------------------------------------------------------------------------
-- users: quem acessa o sistema.
--  * id            INT UNSIGNED AUTO_INCREMENT — chave primária pequena e sequencial.
--  * email         UNIQUE — garante unicidade mesmo se o PHP falhar (duas requisições simultâneas).
--  * password_hash VARCHAR(255) — password_hash() pode crescer no futuro (bcrypt hoje = 60 chars).
--  * perfil        ENUM com DEFAULT 'funcionario' — o valor seguro é o padrão; o admin só nasce no seed.
--  * failed_attempts / locked_until — bloqueio temporário após logins inválidos (desafio adicional).
--  * CHECK         — MySQL aceita '' em coluna NOT NULL; o CHECK impede nome/e-mail só com espaços.
-- ---------------------------------------------------------------------------
CREATE TABLE users (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome            VARCHAR(100) NOT NULL,
  email           VARCHAR(190) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  perfil          ENUM('funcionario','administrador') NOT NULL DEFAULT 'funcionario',
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until    DATETIME NULL DEFAULT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT ck_users_nome  CHECK (CHAR_LENGTH(TRIM(nome))  > 0),
  CONSTRAINT ck_users_email CHECK (CHAR_LENGTH(TRIM(email)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- tickets: chamados. Relação 1:N — um usuário possui vários chamados.
--  * user_id     FK RESTRICT — não se apaga um usuário que tem chamados (histórico preservado).
--  * categoria / prioridade / status  ENUM — o banco rejeita valores fora da lista.
--  * status      DEFAULT 'pendente' — todo chamado nasce pendente (RF04).
--  * prioridade  DEFAULT 'media'.
--  * resposta    TEXT NULL — vazia até o administrador responder.
--  * updated_at  atualizado automaticamente pelo banco.
--  * Índices: (user_id, status) acelera "meus chamados" e os contadores; (status) o painel do admin.
-- ---------------------------------------------------------------------------
CREATE TABLE tickets (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  titulo     VARCHAR(150) NOT NULL,
  descricao  TEXT NOT NULL,
  categoria  ENUM('hardware','software','rede','outros') NOT NULL,
  prioridade ENUM('baixa','media','alta') NOT NULL DEFAULT 'media',
  status     ENUM('pendente','em_atendimento','resolvido') NOT NULL DEFAULT 'pendente',
  resposta   TEXT NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_tickets_user_status (user_id, status),
  KEY ix_tickets_status (status),
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ck_tickets_titulo    CHECK (CHAR_LENGTH(TRIM(titulo))    > 0),
  CONSTRAINT ck_tickets_descricao CHECK (CHAR_LENGTH(TRIM(descricao)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- audit_log: registro de ações (desafio adicional).
--  * user_id SET NULL — o registro sobrevive mesmo que o usuário deixe de existir.
--  * Não guarda senha nem conteúdo de chamados; só o que aconteceu, quem e de qual IP.
-- ---------------------------------------------------------------------------
CREATE TABLE audit_log (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL DEFAULT NULL,
  acao       VARCHAR(50)  NOT NULL,
  detalhe    VARCHAR(255) NULL DEFAULT NULL,
  ip         VARCHAR(45)  NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_audit_user (user_id),
  KEY ix_audit_acao (acao),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
