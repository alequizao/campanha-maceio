-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V11 - Renomeia papel "delegado" -> "coordenador"
--                e adiciona Sistema de Indicacoes (links de convite)
-- =====================================================================
-- Banco compartilhado pelas 3 copias (/, /modelo1, /modelo2).
-- Idempotente o suficiente para reexecucao em ambiente novo.
-- =====================================================================

USE `politica`;

START TRANSACTION;

-- ---------------------------------------------------------------------
-- 1) Renomeia o valor de ENUM `tipo`: delegado -> coordenador
-- ---------------------------------------------------------------------
-- a) Expande o ENUM para conter ambos temporariamente
ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo`
    ENUM('supervisao','delegado','coordenador','fiscal','admin_eleitores') NOT NULL;

-- b) Migra os registros existentes
UPDATE `usuarios` SET `tipo` = 'coordenador' WHERE `tipo` = 'delegado';

-- c) Fecha o ENUM no conjunto final
ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo`
    ENUM('supervisao','coordenador','fiscal','admin_eleitores') NOT NULL;

-- ---------------------------------------------------------------------
-- 2) Sistema de Indicacoes
--    indicacao_token  : token unico do link de convite (coordenador/supervisao)
--    indicado_por_id  : quem indicou este usuario (referrer)
-- ---------------------------------------------------------------------
ALTER TABLE `usuarios`
    ADD COLUMN `indicacao_token` VARCHAR(40) NULL UNIQUE AFTER `ativo`,
    ADD COLUMN `indicado_por_id` INT NULL AFTER `indicacao_token`,
    ADD COLUMN `indicado_em` DATETIME NULL AFTER `indicado_por_id`,
    ADD INDEX `idx_indicado_por` (`indicado_por_id`),
    ADD CONSTRAINT `fk_usuario_indicador`
        FOREIGN KEY (`indicado_por_id`) REFERENCES `usuarios`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

COMMIT;
