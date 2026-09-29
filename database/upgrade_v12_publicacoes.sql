-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V12 - Mural de Campanha (publicacoes de midias sociais)
-- Admin (supervisao) publica imagens/videos/links; todos abaixo veem.
-- =====================================================================
USE `politica`;

CREATE TABLE IF NOT EXISTS `publicacoes` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `autor_id`   INT NOT NULL,
    `texto`      TEXT NULL,
    `midia_path` VARCHAR(255) NULL COMMENT 'Arquivo enviado (imagem ou video)',
    `midia_tipo` ENUM('nenhum','imagem','video') NOT NULL DEFAULT 'nenhum',
    `link_url`   VARCHAR(500) NULL COMMENT 'Link externo (rede social)',
    `link_label` VARCHAR(120) NULL COMMENT 'Rotulo do botao do link',
    `ativo`      TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pub_ativo_created` (`ativo`, `created_at`),
    CONSTRAINT `fk_pub_autor`
        FOREIGN KEY (`autor_id`) REFERENCES `usuarios`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
