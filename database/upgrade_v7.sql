-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V7 - Adiciona numero do titulo de eleitor em eleitores
-- =====================================================================
--  1. Adiciona coluna numero_titulo (apenas digitos, 12 caracteres no TSE)
--  2. Indice nao-unico para busca; unicidade tratada no app (permite NULL
--     para multiplos cadastros sem titulo informado)
-- =====================================================================

USE `politica`;

ALTER TABLE `eleitores`
    ADD COLUMN `numero_titulo` VARCHAR(15) NULL
        COMMENT 'Numero do titulo de eleitor (somente digitos)'
        AFTER `cpf`,
    ADD INDEX `idx_numero_titulo` (`numero_titulo`);
