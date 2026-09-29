-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- ---------------------------------------------------------------------------
-- v18 - CONFERENCIA DO TITULO NO SITE DO TSE
--
-- A equipe abre a "Ficha completa dos cadastros", copia o numero do titulo,
-- consulta no site do TSE e volta para marcar o que encontrou. Estas colunas
-- guardam esse trabalho: o que foi conferido, quando, por quem e o resultado.
-- Registro sem tse_situacao = ainda NAO conferido (pendente).
-- ---------------------------------------------------------------------------

ALTER TABLE eleitores
    ADD COLUMN tse_situacao     VARCHAR(30)  DEFAULT NULL
        COMMENT 'ok | divergente | nao_encontrado | irregular | outro_municipio (NULL = nao conferido)',
    ADD COLUMN tse_conferido_em DATETIME     DEFAULT NULL,
    ADD COLUMN tse_conferido_por INT(11)     DEFAULT NULL,
    ADD COLUMN tse_observacao   VARCHAR(255) DEFAULT NULL,
    ADD KEY idx_tse_situacao (tse_situacao);
