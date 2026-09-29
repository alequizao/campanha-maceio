-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- ---------------------------------------------------------------------------
-- v19 - BIOMETRIA PENDENTE
--
-- A consulta no TSE mostra, alem da situacao do titulo, se a pessoa ja fez a
-- coleta biometrica. Sao coisas INDEPENDENTES: da para ter o titulo regular e
-- faltar biometria. Por isso a informacao mora em coluna propria, e nao como
-- mais um resultado de tse_situacao - senao marcar a biometria apagaria o
-- resultado da conferencia do titulo.
--
-- NULL = ninguem informou ainda | 'ok' = biometria feita | 'falta' = pendente.
-- Quem esta com 'falta' precisa ir a Justica Eleitoral antes do prazo, ou o
-- titulo pode ser cancelado - por isso vira lista de trabalho da campanha.
-- ---------------------------------------------------------------------------

ALTER TABLE eleitores
    ADD COLUMN tse_biometria    VARCHAR(10) DEFAULT NULL
        COMMENT 'ok | falta (NULL = nao informado)',
    ADD COLUMN tse_biometria_em DATETIME    DEFAULT NULL,
    ADD KEY idx_tse_biometria (tse_biometria);
