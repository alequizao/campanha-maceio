-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V4 - Integracao com base do TSE (Alagoas)
-- =====================================================================
-- Cria tabela com agregado por secao (perfil_eleitor_secao_ATUAL_AL)
-- Para validar zona/secao no cadastro e auto-preencher local de votacao.
--
-- Importacao via CLI: php database/import_tse.php <caminho_csv>
-- =====================================================================

USE `politica`;

-- Coluna que recebe o local de votacao auto-preenchido a partir do TSE
ALTER TABLE `eleitores`
    ADD COLUMN IF NOT EXISTS `local_votacao` VARCHAR(255) NULL AFTER `secao`;

DROP TABLE IF EXISTS `tse_secoes`;
CREATE TABLE `tse_secoes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `cd_municipio` INT NOT NULL,
    `nm_municipio` VARCHAR(120) NOT NULL,
    `nr_zona` INT NOT NULL,
    `nr_secao` INT NOT NULL,
    `nr_local_votacao` INT NULL,
    `nm_local_votacao` VARCHAR(255) NULL,
    `total_eleitores` INT NOT NULL DEFAULT 0,
    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_zona_secao` (`nr_zona`, `nr_secao`),
    INDEX `idx_municipio` (`nm_municipio`),
    INDEX `idx_cd_municipio` (`cd_municipio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
