-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V13 - Senha visivel para o supervisor (visao completa)
-- ATENCAO: armazena a senha em texto puro, visivel apenas para a
-- supervisao. Facilita o suporte a equipe, porem reduz a seguranca
-- caso o banco vaze. Pode ser desativado removendo a coluna.
-- =====================================================================
USE `politica`;
ALTER TABLE `usuarios`
    ADD COLUMN `senha_visivel` VARCHAR(255) NULL AFTER `senha`;
