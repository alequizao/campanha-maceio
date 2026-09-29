-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V2 - Sistema de Campanha Maceio
-- =====================================================================
-- Aplicar APENAS em bancos ja existentes (criados com schema.sql v1).
-- Para instalacoes novas, use direto o schema.sql atualizado.
--
-- Execute como o usuario do banco (XAMPP/phpMyAdmin):
--   mysql -u politica -p politica < database/upgrade_v2.sql
--
-- ALTERACOES:
--  1. Renomeia coordenador_id -> delegado_id em usuarios
--  2. Adiciona 'delegado' e 'lideranca_fiscal' ao enum tipo
--  3. Renomeia status 'nao_apoia' -> 'nao_apto' em eleitores
--  4. Adiciona endereco completo (cep, numero, lat, lng) em usuarios
--  5. Adiciona campos estadual e federal em eleitores
-- =====================================================================

USE `politica`;

-- ---- 1. usuarios.tipo : adicionar delegado, lideranca_fiscal ----------
-- Cria a coluna nova com todos os valores possiveis (transitorio)
ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo` ENUM('supervisao','coordenador','delegado','lideranca','lideranca_fiscal') NOT NULL;

-- Migra os registros: coordenador -> delegado
UPDATE `usuarios` SET `tipo` = 'delegado' WHERE `tipo` = 'coordenador';

-- Remove o valor antigo do enum
ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo` ENUM('supervisao','delegado','lideranca','lideranca_fiscal') NOT NULL;

-- ---- 2. usuarios.coordenador_id -> delegado_id -----------------------
-- Drop FK antiga primeiro (se existir)
SET @fk_exists := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND CONSTRAINT_NAME = 'fk_usuario_coordenador'
);
SET @sql := IF(@fk_exists > 0, 'ALTER TABLE `usuarios` DROP FOREIGN KEY `fk_usuario_coordenador`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Drop indice antigo, se existir
SET @ix_exists := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuarios'
      AND INDEX_NAME = 'idx_coordenador'
);
SET @sql := IF(@ix_exists > 0, 'ALTER TABLE `usuarios` DROP INDEX `idx_coordenador`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Renomeia a coluna
ALTER TABLE `usuarios`
    CHANGE COLUMN `coordenador_id` `delegado_id` INT NULL
    COMMENT 'Aplicavel para tipo lideranca e lideranca_fiscal';

-- Recria FK e indice com nomes novos
ALTER TABLE `usuarios`
    ADD INDEX `idx_delegado` (`delegado_id`),
    ADD CONSTRAINT `fk_usuario_delegado`
        FOREIGN KEY (`delegado_id`) REFERENCES `usuarios`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- ---- 3. usuarios: campos de endereco completo + geolocalizacao -------
ALTER TABLE `usuarios`
    ADD COLUMN `cep`         VARCHAR(9)    NULL AFTER `telefone`,
    ADD COLUMN `logradouro`  VARCHAR(180)  NULL AFTER `cep`,
    ADD COLUMN `numero`      VARCHAR(20)   NULL AFTER `logradouro`,
    ADD COLUMN `complemento` VARCHAR(120)  NULL AFTER `numero`,
    ADD COLUMN `bairro`      VARCHAR(120)  NULL AFTER `complemento`,
    ADD COLUMN `cidade`      VARCHAR(120)  NULL DEFAULT 'Maceio' AFTER `bairro`,
    ADD COLUMN `estado`      VARCHAR(2)    NULL DEFAULT 'AL' AFTER `cidade`,
    ADD COLUMN `latitude`    DECIMAL(10,7) NULL AFTER `estado`,
    ADD COLUMN `longitude`   DECIMAL(10,7) NULL AFTER `latitude`;

-- ---- 4. eleitores.status : nao_apoia -> nao_apto ---------------------
ALTER TABLE `eleitores`
    MODIFY COLUMN `status` ENUM('confirmado','indeciso','nao_apoia','nao_apto') NOT NULL DEFAULT 'indeciso';

UPDATE `eleitores` SET `status` = 'nao_apto' WHERE `status` = 'nao_apoia';

ALTER TABLE `eleitores`
    MODIFY COLUMN `status` ENUM('confirmado','indeciso','nao_apto') NOT NULL DEFAULT 'indeciso';

-- ---- 5. eleitores: estadual + federal --------------------------------
ALTER TABLE `eleitores`
    ADD COLUMN `estadual` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Vota estadual' AFTER `status`,
    ADD COLUMN `federal`  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Vota federal'  AFTER `estadual`,
    ADD INDEX `idx_estadual` (`estadual`),
    ADD INDEX `idx_federal`  (`federal`);

-- ---- 6. Default city Maceio em eleitores -----------------------------
ALTER TABLE `eleitores`
    MODIFY COLUMN `cidade` VARCHAR(120) NULL DEFAULT 'Maceio';

-- ---- 7. Limpar dados de outras cidades (opcional) --------------------
-- Descomente as linhas abaixo se quiser remover registros que nao sao Maceio:
-- DELETE FROM `eleitores` WHERE `cidade` IS NOT NULL AND `cidade` != 'Maceio';
-- DELETE FROM `bairros`   WHERE `cidade` != 'Maceio';
-- DELETE FROM `zonas`     WHERE `cidade` != 'Maceio';

-- =====================================================================
-- FIM DO UPGRADE V2
-- =====================================================================
SELECT 'Upgrade v2 concluido com sucesso' AS status;
