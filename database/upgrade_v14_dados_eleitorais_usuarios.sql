-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- upgrade_v14: dados eleitorais no cadastro de usuarios.
-- Numero do titulo, zona e secao sao obrigatorios para todas as hierarquias,
-- EXCETO supervisao (admin master) — por isso as colunas sao NULL no banco
-- e a obrigatoriedade e aplicada na aplicacao (app/models/Usuario.php).
-- CPF e opcional em todos os cadastros.

ALTER TABLE usuarios
    ADD COLUMN cpf            VARCHAR(14) NULL AFTER telefone,
    ADD COLUMN numero_titulo  VARCHAR(15) NULL AFTER cpf,
    ADD COLUMN zona_eleitoral VARCHAR(10) NULL AFTER numero_titulo,
    ADD COLUMN secao          VARCHAR(10) NULL AFTER zona_eleitoral;
