-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V8 - Indice para ORDER BY created_at na listagem de eleitores
-- =====================================================================
-- Sem este indice, a query paginada faz filesort em 27k+ linhas e demora
-- ~600ms; com ele cai para < 15ms.
-- =====================================================================

USE `politica`;

ALTER TABLE `eleitores` ADD INDEX `idx_created` (`created_at`);
