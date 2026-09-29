-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- ------------------------------------------------------------------
-- Migracao: usuario master, API (tokens + log) e Versoes.
-- Aditiva: nao altera nem remove nada existente alem de ACRESCENTAR
-- o valor 'master' ao ENUM de usuarios.tipo.
-- ------------------------------------------------------------------

ALTER TABLE usuarios
    MODIFY COLUMN tipo
    ENUM('supervisao','coordenador','fiscal','admin_eleitores','master')
    COLLATE utf8mb4_unicode_ci NOT NULL;

CREATE TABLE IF NOT EXISTS api_tokens (
    id            INT(11) NOT NULL AUTO_INCREMENT,
    nome          VARCHAR(120) NOT NULL COMMENT 'Para que serve este token',
    token_hash    CHAR(64)     NOT NULL COMMENT 'sha256 do token; o valor puro nunca e guardado',
    prefixo       VARCHAR(12)  NOT NULL COMMENT 'Inicio do token, para identificar na lista',
    escopo        ENUM('leitura','escrita') NOT NULL DEFAULT 'leitura',
    criado_por    INT(11)      DEFAULT NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_uso_em DATETIME     DEFAULT NULL,
    total_usos    INT(11)      NOT NULL DEFAULT 0,
    revogado_em   DATETIME     DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_token_hash (token_hash),
    KEY idx_revogado (revogado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_log (
    id         BIGINT(20) NOT NULL AUTO_INCREMENT,
    token_id   INT(11)      DEFAULT NULL,
    metodo     VARCHAR(8)   NOT NULL,
    rota       VARCHAR(120) NOT NULL,
    status     SMALLINT(6)  NOT NULL,
    ip         VARCHAR(45)  DEFAULT NULL,
    ms         INT(11)      DEFAULT NULL,
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_token (token_id),
    KEY idx_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS versoes (
    id         INT(11) NOT NULL AUTO_INCREMENT,
    versao     VARCHAR(20)  NOT NULL,
    titulo     VARCHAR(160) NOT NULL,
    resumo     TEXT         DEFAULT NULL,
    lancada_em DATE         NOT NULL,
    -- 'estimada' marca as versoes reconstruidas a partir do codigo, cuja
    -- data e descricao sao aproximadas e precisam de revisao humana.
    origem     ENUM('registrada','estimada') NOT NULL DEFAULT 'registrada',
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_versao (versao),
    KEY idx_lancada (lancada_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS versao_itens (
    id        INT(11) NOT NULL AUTO_INCREMENT,
    versao_id INT(11) NOT NULL,
    tipo      ENUM('novo','melhoria','correcao') NOT NULL DEFAULT 'novo',
    descricao VARCHAR(400) NOT NULL,
    ordem     INT(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_versao (versao_id),
    CONSTRAINT fk_versao_itens FOREIGN KEY (versao_id)
        REFERENCES versoes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
