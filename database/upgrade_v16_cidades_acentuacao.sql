-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- ============================================================
-- upgrade_v16_cidades_acentuacao.sql
-- ------------------------------------------------------------
-- Corrige a grafia das cidades gravadas em `usuarios.cidade`.
--
-- CAUSA: o preenchimento automatico pela base do TSE (que devolve
-- em CAIXA ALTA) capitalizava com a regex JS /\b\w/ + /\B\w/, e em
-- JavaScript \w NAO reconhece letras acentuadas. Resultado:
--   MACEIO (com acento)  -> "MaceiÓ"
--   TEOTONIO VILELA      -> "TeotÔNio Vilela"
--   PAO DE ACUCAR        -> "PÃO De AÇÚCar"
-- Corrigido em app/views/layouts/tse_feedback_js.php (funcao
-- capitalizar()), que agora usa toLowerCase() + charAt e mantem
-- preposicoes em minusculo.
--
-- Este script arruma os registros ja gravados. Usa BINARY para
-- distinguir grafias que a collation do banco trata como iguais.
-- Faca backup antes:
--   mysqldump -upolitica -ppolitica politica usuarios > backup-usuarios.sql
-- ============================================================

UPDATE usuarios SET cidade = 'Maceió'            WHERE BINARY cidade IN ('MaceiÓ', 'Maceio', 'MACEIÓ', 'MACEIO', 'maceio');
UPDATE usuarios SET cidade = 'Jundiá'            WHERE BINARY cidade = 'JundiÁ';
UPDATE usuarios SET cidade = 'Chã Preta'         WHERE BINARY cidade = 'ChÃ Preta';
UPDATE usuarios SET cidade = 'Pão de Açúcar'     WHERE BINARY cidade = 'PÃO De AÇÚCar';
UPDATE usuarios SET cidade = 'Teotônio Vilela'   WHERE BINARY cidade = 'TeotÔNio Vilela';

-- Preposicoes que ficaram com inicial maiuscula no mesmo processo
UPDATE usuarios SET cidade = 'Porto de Pedras'      WHERE BINARY cidade = 'Porto De Pedras';
UPDATE usuarios SET cidade = 'Passo de Camaragibe'  WHERE BINARY cidade = 'Passo De Camaragibe';
UPDATE usuarios SET cidade = 'Santa Luzia do Norte' WHERE BINARY cidade = 'Santa Luzia Do Norte';
UPDATE usuarios SET cidade = 'São Miguel dos Campos' WHERE BINARY cidade = 'Sao Miguel dos Campos';

-- Conferencia
-- SELECT cidade, COUNT(*) FROM usuarios WHERE cidade <> '' GROUP BY BINARY cidade ORDER BY 2 DESC;
