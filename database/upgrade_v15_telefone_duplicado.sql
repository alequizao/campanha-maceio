-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- upgrade v2.2 — permite telefone duplicado entre eleitores
-- Motivo: familias que moram na mesma casa dividem um unico numero.
-- O bloqueio passou a ser controlado por PERMITIR_TELEFONE_DUPLICADO
-- em config/config.php (true = permite, apenas avisa no formulario).
ALTER TABLE `eleitores` DROP INDEX `telefone`, ADD INDEX `idx_telefone` (`telefone`);
