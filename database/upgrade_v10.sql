-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V10 - Reducao de 8 RAs para 6 macrorregioes operacionais
-- =====================================================================
-- Reorganiza as antigas 8 Regioes Administrativas em 6 macrorregioes:
--   R-1 Litoral Norte    : Paripueira ate Jacarecica
--   R-2 Orla             : Cruz das Almas ate Centro
--   R-3 Centro-Lagunar   : Praca do Pirulito ao Pontal da Barra
--   R-4 Parte Alta       : Farol/Pinheiro/Bebedouro/Jacintinho (consolidada)
--   R-5 Benedito Bentes  : Benedito Bentes + Antares
--   R-6 Isolada          : Cidade Universitaria (Federal) ao Novo Brasil
--
-- Reatribui bairros por nome e remapeia vinculos delegado->regiao.
-- =====================================================================

USE `politica`;

START TRANSACTION;

-- ---------------------------------------------------------------------
-- 1) Stage do remapeamento delegado->regiao antes de mudar a semantica
--    dos IDs em `regioes`. Mapeamento:
--      antigo 1 (Orla)            -> novo 2 (Orla)
--      antigo 2 (Centro/Lagunar)  -> novo 3 (Centro-Lagunar)
--      antigo 3 (Parte Alta)      -> novo 4 (Parte Alta)
--      antigo 4 (Bebedouro)       -> novo 4 (Parte Alta)
--      antigo 5 (Jacintinho)      -> novo 4 (Parte Alta)
--      antigo 6 (Benedito Bentes) -> novo 5 (Benedito Bentes)
--      antigo 7 (Tabuleiro)       -> novo 6 (Isolada)
--      antigo 8 (Litoral Norte)   -> novo 1 (Litoral Norte)
-- ---------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS `tmp_user_regiao_v10`;
CREATE TEMPORARY TABLE `tmp_user_regiao_v10` (
    `usuario_id` INT NOT NULL,
    `regiao_id`  INT NOT NULL,
    PRIMARY KEY (`usuario_id`, `regiao_id`)
) ENGINE=InnoDB;

INSERT IGNORE INTO `tmp_user_regiao_v10` (`usuario_id`, `regiao_id`)
SELECT `usuario_id`,
       CASE `regiao_id`
           WHEN 1 THEN 2
           WHEN 2 THEN 3
           WHEN 3 THEN 4
           WHEN 4 THEN 4
           WHEN 5 THEN 4
           WHEN 6 THEN 5
           WHEN 7 THEN 6
           WHEN 8 THEN 1
           ELSE `regiao_id`
       END AS `regiao_id`
  FROM `usuario_regioes`;

-- Limpa vinculos antigos (vamos restaurar com os novos IDs ao final).
DELETE FROM `usuario_regioes`;

-- ---------------------------------------------------------------------
-- 2) Reescreve a tabela `regioes` para conter exatamente 6 macrorregioes.
--    Mantem os IDs 1..6 (atualiza nome/cor/descricao) e remove 7..8.
-- ---------------------------------------------------------------------
INSERT INTO `regioes` (`id`, `nome`, `cor`, `descricao`) VALUES
(1, 'R-1 Litoral Norte',
    '#14B8A6',
    'Paripueira ate Jacarecica: Ipioca, Pescaria, Riacho Doce, Garca Torta, Guaxuma e Jacarecica.'),
(2, 'R-2 Orla-Centro',
    '#0EA5E9',
    'Cruz das Almas ate Centro: Cruz das Almas, Jatiuca, Mangabeiras, Ponta Verde, Pajucara, Ponta da Terra, Poco, Jaragua e Centro.'),
(3, 'R-3 Centro-Lagunar',
    '#8B5CF6',
    'Praca do Pirulito ao Pontal da Barra: Prado, Trapiche da Barra, Levada, Vergel do Lago, Ponta Grossa e Pontal da Barra.'),
(4, 'R-4 Parte Alta',
    '#F59E0B',
    'Parte alta consolidada (Farol/Pinheiro/Bebedouro/Jacintinho + eixo Tabuleiro): Farol, Pitanguinha, Pinheiro, Gruta de Lourdes, Canaa, Santo Amaro, Jardim Petropolis, Ouro Preto, Bebedouro, Bom Parto, Cha da Jaqueira, Cha de Bebedouro, Mutange, Fernao Velho, Rio Novo, Petropolis, Santa Amelia, Jacintinho, Feitosa, Barro Duro, Serraria, Sao Jorge, Tabuleiro do Martins, Clima Bom, Santa Lucia e Antares.'),
(5, 'R-5 Benedito Bentes',
    '#F97316',
    'Benedito Bentes (maior reduto popular da capital).'),
(6, 'R-6 Isolada',
    '#EF4444',
    'Cidade Universitaria (Federal) ao Novo Brasil: Cidade Universitaria e Santos Dumont.')
ON DUPLICATE KEY UPDATE
    `nome`      = VALUES(`nome`),
    `cor`       = VALUES(`cor`),
    `descricao` = VALUES(`descricao`);

-- Remove regioes que sobraram (antigas 7 e 8). O FK em usuario_regioes
-- e ON DELETE CASCADE, mas ja limpamos a tabela acima. O FK em bairros
-- e ON DELETE SET NULL; vamos reatribuir os bairros logo na sequencia.
DELETE FROM `regioes` WHERE `id` > 6;

-- ---------------------------------------------------------------------
-- 3) Restaura vinculos delegado->regiao usando os novos IDs.
--    INSERT IGNORE evita PK duplicada quando varias regioes antigas
--    colapsam na mesma nova (ex.: antigos 3,4,5 -> novo 4).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `usuario_regioes` (`usuario_id`, `regiao_id`)
SELECT `usuario_id`, `regiao_id`
  FROM `tmp_user_regiao_v10`
 WHERE `regiao_id` BETWEEN 1 AND 6;

DROP TEMPORARY TABLE `tmp_user_regiao_v10`;

-- ---------------------------------------------------------------------
-- 4) Reatribui `bairros.regiao_id` para a nova estrutura.
-- ---------------------------------------------------------------------
-- R-1 Litoral Norte
UPDATE `bairros`
   SET `regiao_id` = 1
 WHERE `cidade` = 'Maceio'
   AND `nome` IN ('Ipioca','Pescaria','Riacho Doce','Garca Torta','Guaxuma','Jacarecica');

-- R-2 Orla
UPDATE `bairros`
   SET `regiao_id` = 2
 WHERE `cidade` = 'Maceio'
   AND `nome` IN ('Cruz das Almas','Jatiuca','Mangabeiras','Ponta Verde','Pajucara','Ponta da Terra','Poco','Jaragua','Centro');

-- R-3 Centro-Lagunar
UPDATE `bairros`
   SET `regiao_id` = 3
 WHERE `cidade` = 'Maceio'
   AND `nome` IN ('Prado','Trapiche da Barra','Levada','Vergel do Lago','Ponta Grossa','Pontal da Barra');

-- R-4 Parte Alta (consolidada)
UPDATE `bairros`
   SET `regiao_id` = 4
 WHERE `cidade` = 'Maceio'
   AND `nome` IN (
        'Farol','Pitanguinha','Pinheiro','Gruta de Lourdes','Canaa','Santo Amaro','Jardim Petropolis','Ouro Preto',
        'Bebedouro','Bom Parto','Cha da Jaqueira','Cha de Bebedouro','Mutange','Fernao Velho','Rio Novo','Petropolis','Santa Amelia',
        'Jacintinho','Feitosa','Barro Duro','Serraria','Sao Jorge',
        'Tabuleiro do Martins','Clima Bom','Santa Lucia','Antares'
   );

-- R-5 Benedito Bentes
UPDATE `bairros`
   SET `regiao_id` = 5
 WHERE `cidade` = 'Maceio'
   AND `nome` IN ('Benedito Bentes');

-- R-6 Isolada (Federal ao Novo Brasil)
UPDATE `bairros`
   SET `regiao_id` = 6
 WHERE `cidade` = 'Maceio'
   AND `nome` IN ('Cidade Universitaria','Santos Dumont');

COMMIT;
