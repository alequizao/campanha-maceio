-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V9 - Novo tipo de usuario: admin_eleitores
-- =====================================================================
-- Usuario administrativo com acesso restrito a cadastro/edicao de
-- eleitores (sem dashboard, mapa RA, usuarios ou relatorios).
-- =====================================================================

USE `politica`;

ALTER TABLE `usuarios`
    MODIFY COLUMN `tipo` ENUM('supervisao','delegado','fiscal','admin_eleitores')
    NOT NULL;

-- Usuario padrao para gestao de eleitores.
-- Email: admin.eleitores@politica.com  | Senha: admin123
-- Hash gerado com password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO `usuarios`
    (`nome`, `email`, `senha`, `tipo`, `delegado_id`, `telefone`, `ativo`)
VALUES
    ('Admin Eleitores',
     'admin.eleitores@politica.com',
     '$2y$10$ck8XSwgWmcXzy03CIdK1suNhCnbm86e4OR4SqFK0jfdkscPTPJ56i',
     'admin_eleitores',
     NULL,
     NULL,
     1)
ON DUPLICATE KEY UPDATE `tipo` = 'admin_eleitores', `ativo` = 1;
