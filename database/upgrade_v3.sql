-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V3 - Sistema de Campanha Maceio
-- =====================================================================
-- Aplicar APENAS em bancos ja existentes (criados com schema.sql v1/v2).
--
-- ALTERACOES:
--  1. Renomeia tipo 'lideranca' / 'lideranca_fiscal' -> 'fiscal'
--  2. Adiciona telefone2 em eleitores (segundo contato telefonico)
--  3. Torna zona_eleitoral e secao OBRIGATORIOS em eleitores
-- =====================================================================

USE `politica`;

-- 1. Adiciona temporariamente o valor 'fiscal' ao enum
ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo`
    ENUM('supervisao','delegado','lideranca','lideranca_fiscal','fiscal') NOT NULL;

-- Migra registros existentes
UPDATE `usuarios` SET `tipo` = 'fiscal'
 WHERE `tipo` IN ('lideranca','lideranca_fiscal');

-- Remove os valores antigos do enum
ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo`
    ENUM('supervisao','delegado','fiscal') NOT NULL;

-- 2. Segundo telefone (opcional)
ALTER TABLE `eleitores`
    ADD COLUMN `telefone2` VARCHAR(20) NULL AFTER `telefone`;

-- 3. Zona e Secao obrigatorios
-- Preenche valores ausentes com '-' antes de aplicar NOT NULL
UPDATE `eleitores` SET `zona_eleitoral` = '-'
 WHERE `zona_eleitoral` IS NULL OR `zona_eleitoral` = '';
UPDATE `eleitores` SET `secao` = '-'
 WHERE `secao` IS NULL OR `secao` = '';

ALTER TABLE `eleitores`
    MODIFY COLUMN `zona_eleitoral` VARCHAR(10) NOT NULL,
    MODIFY COLUMN `secao` VARCHAR(10) NOT NULL;
