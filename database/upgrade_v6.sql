-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V6 - Vinculo many-to-many entre Usuario (delegado) e Regioes
-- =====================================================================
USE `politica`;

DROP TABLE IF EXISTS `usuario_regioes`;
CREATE TABLE `usuario_regioes` (
    `usuario_id` INT NOT NULL,
    `regiao_id`  INT NOT NULL,
    PRIMARY KEY (`usuario_id`, `regiao_id`),
    INDEX `idx_regiao` (`regiao_id`),
    CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ur_regiao`  FOREIGN KEY (`regiao_id`)  REFERENCES `regioes`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
