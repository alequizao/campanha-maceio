-- Rádio da campanha (campanhamaceio.com/radio) — banco próprio `radio`
-- Usuários do rádio entram só com o "usuário" (sem senha), cadastrados pelo admin.
-- Administradores (role=admin) usam senha e só acessam /radio/admin.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid          CHAR(36)     NOT NULL UNIQUE,
  username      VARCHAR(40)  NOT NULL UNIQUE,   -- normalizado: minúsculo, sem acento
  display_name  VARCHAR(60)  NOT NULL,
  password_hash VARCHAR(255) NULL,              -- só administradores
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  is_blocked    TINYINT(1)   NOT NULL DEFAULT 0,
  muted_until   DATETIME     NULL,
  kicked_until  DATETIME     NULL,
  avatar_color  VARCHAR(9)   NOT NULL DEFAULT '#2563EB',
  online_channel_id INT UNSIGNED NULL,          -- presença (escrita pelo servidor WS)
  last_ip       VARCHAR(45)  NULL,
  last_login    DATETIME     NULL,
  last_seen     DATETIME     NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS channels (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(60)  NOT NULL,
  is_general       TINYINT(1)   NOT NULL DEFAULT 0,
  is_restricted    TINYINT(1)   NOT NULL DEFAULT 0, -- opcional: só membros escolhidos
  max_talk_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  sort_order       INT          NOT NULL DEFAULT 0,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS channel_members (
  channel_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  PRIMARY KEY (channel_id, user_id),
  KEY idx_user (user_id),
  CONSTRAINT fk_cm_channel FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aparelhos lembrados (token 1 ano) e sessões do admin (12 h). Só o SHA-256 do token.
CREATE TABLE IF NOT EXISTS sessions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  kind        ENUM('device','admin') NOT NULL DEFAULT 'device',
  token_hash  CHAR(64)     NOT NULL UNIQUE,
  user_agent  VARCHAR(255) NULL,
  ip          VARCHAR(45)  NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at  DATETIME     NOT NULL,
  KEY idx_user (user_id),
  KEY idx_exp (expires_at),
  CONSTRAINT fk_s_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contadores de rate limit (login por IP etc.)
CREATE TABLE IF NOT EXISTS rate_hits (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket     VARCHAR(20) NOT NULL,
  k          VARCHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_b_k_t (bucket, k, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Avisos do painel para o servidor WS (expulsar, silenciar, canais mudaram...)
CREATE TABLE IF NOT EXISTS signals (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind       VARCHAR(20) NOT NULL,
  user_id    INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  channel_id INT UNSIGNED NULL,
  type       VARCHAR(30) NOT NULL,
  detail     VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(60) PRIMARY KEY,
  v TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  endpoint      VARCHAR(500) NOT NULL,
  endpoint_hash CHAR(64)     NOT NULL UNIQUE,
  p256dh        VARCHAR(120) NOT NULL,
  auth_key      VARCHAR(60)  NOT NULL,
  user_agent    VARCHAR(255) NULL,
  fail_count    INT NOT NULL DEFAULT 0,
  last_sent_at  DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id),
  CONSTRAINT fk_ps_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO channels (name, is_general, sort_order)
SELECT 'Geral', 1, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM channels WHERE is_general = 1);
