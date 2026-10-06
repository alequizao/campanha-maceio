-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- ============================================================================
-- upgrade_v17_pesquisas_exclusoes.sql
-- ----------------------------------------------------------------------------
-- Versao 2.5 - "Rodadas de pesquisa, exclusao com historico e bloqueio"
--
-- O QUE ESTA MIGRACAO ENTREGA
--   1) RODADAS DE PESQUISA (tabela `pesquisas`): cada eleitor e cada usuario
--      passa a saber em QUAL pesquisa foi cadastrado (1a, 2a, 3a...).
--   2) EXCLUSAO LOGICA de eleitores: nada mais e apagado do banco. O registro
--      recebe ativo = 0, motivo, data, autor e a rodada em que saiu.
--   3) LISTA DE BLOQUEIO (tabela `bloqueios`): quem sai por motivo definitivo
--      (vota em outro candidato, pediu para sair, falecido) NAO PODE ser
--      recadastrado por nenhum fiscal, em nenhuma rodada.
--   4) HISTORICO PERMANENTE (tabela `eleitores_historico`): guarda exclusao,
--      reativacao, remanejamento e recuperacao com snapshot dos dados, para
--      que a informacao sobreviva mesmo que o registro mude de dono.
--   5) HISTORICO DE CONTATO (tabela `contatos`): cada ligacao/WhatsApp com o
--      resultado (atendeu, nao atende, numero inexistente, recusou...).
--
-- REGRAS DE NEGOCIO APLICADAS PELO CODIGO (app/models/Eleitor.php)
--   - Eleitor excluido NAO conta no limite de 25 por fiscal.
--   - Eleitor excluido pode ser EDITADO e REMANEJADO de um fiscal para outro.
--   - Eleitor excluido NAO pode ser recadastrado (barrado por titulo/CPF).
--   - Somente supervisao / master REATIVAM um eleitor excluido.
--
-- SEGURANCA: rode o backup antes.
--   mysqldump -upolitica -ppolitica politica > database/backup-pre-v17-AAAAMMDD.sql
-- ============================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1) RODADAS DE PESQUISA
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pesquisas` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `numero`      INT(11)      NOT NULL COMMENT '1 = 1a pesquisa, 2 = 2a pesquisa...',
  `nome`        VARCHAR(120) NOT NULL,
  `descricao`   VARCHAR(255)          DEFAULT NULL,
  `data_inicio` DATE         NOT NULL,
  `data_fim`    DATE                  DEFAULT NULL COMMENT 'NULL = rodada em andamento',
  `ativa`       TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'so uma pode estar ativa',
  `criado_em`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pesquisa_numero` (`numero`),
  KEY `idx_pesquisa_ativa` (`ativa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rodada 1: tudo o que ja existia no sistema.
-- Rodada 2: comeca hoje e fica ATIVA (todo cadastro novo cai nela).
INSERT INTO `pesquisas` (`numero`, `nome`, `descricao`, `data_inicio`, `data_fim`, `ativa`)
SELECT 1, '1a Pesquisa', 'Montagem da base: cadastro inicial de fiscais e eleitores.',
       '2026-06-24', '2026-08-07', 0
WHERE NOT EXISTS (SELECT 1 FROM `pesquisas` WHERE `numero` = 1);

INSERT INTO `pesquisas` (`numero`, `nome`, `descricao`, `data_inicio`, `data_fim`, `ativa`)
SELECT 2, '2a Pesquisa', 'Primeira rodada de ligacoes e qualificacao da base.',
       '2026-08-08', NULL, 1
WHERE NOT EXISTS (SELECT 1 FROM `pesquisas` WHERE `numero` = 2);

-- ---------------------------------------------------------------------------
-- 2) ELEITORES: exclusao logica + rodada de origem
-- ---------------------------------------------------------------------------
ALTER TABLE `eleitores`
  ADD COLUMN `pesquisa_id`          INT(11)      DEFAULT NULL COMMENT 'rodada em que foi cadastrado'          AFTER `lideranca_id`,
  ADD COLUMN `ativo`                TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '0 = excluido (nunca apagamos)'   AFTER `status`,
  ADD COLUMN `motivo_saida`         VARCHAR(40)  DEFAULT NULL COMMENT 'nao_atende, numero_nao_existe, nao_e_da_campanha...' AFTER `ativo`,
  ADD COLUMN `motivo_detalhe`       VARCHAR(255) DEFAULT NULL                                                 AFTER `motivo_saida`,
  ADD COLUMN `excluido_em`          DATETIME     DEFAULT NULL                                                 AFTER `motivo_detalhe`,
  ADD COLUMN `excluido_por`         INT(11)      DEFAULT NULL                                                 AFTER `excluido_em`,
  ADD COLUMN `excluido_pesquisa_id` INT(11)      DEFAULT NULL COMMENT 'rodada em que saiu'                    AFTER `excluido_por`,
  ADD COLUMN `bloqueado`            TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = nunca mais entra em lista'   AFTER `excluido_pesquisa_id`,
  ADD COLUMN `reativado_em`         DATETIME     DEFAULT NULL                                                 AFTER `bloqueado`,
  ADD COLUMN `reativado_por`        INT(11)      DEFAULT NULL                                                 AFTER `reativado_em`,
  ADD COLUMN `origem_registro`      VARCHAR(30)  NOT NULL DEFAULT 'sistema' COMMENT 'sistema | recuperado_backup | api | cadastro_publico' AFTER `reativado_por`,
  ADD KEY `idx_eleitor_ativo`     (`ativo`),
  ADD KEY `idx_eleitor_bloqueado` (`bloqueado`),
  ADD KEY `idx_eleitor_pesquisa`  (`pesquisa_id`),
  ADD KEY `idx_eleitor_motivo`    (`motivo_saida`);

-- Tudo o que ja estava na base pertence a 1a pesquisa e esta ativo.
UPDATE `eleitores`
   SET `pesquisa_id` = (SELECT `id` FROM `pesquisas` WHERE `numero` = 1)
 WHERE `pesquisa_id` IS NULL;

-- ---------------------------------------------------------------------------
-- 3) USUARIOS (fiscais, coordenadores...): rodada de origem
-- ---------------------------------------------------------------------------
ALTER TABLE `usuarios`
  ADD COLUMN `pesquisa_id` INT(11) DEFAULT NULL COMMENT 'rodada em que entrou na equipe' AFTER `ativo`,
  ADD KEY `idx_usuario_pesquisa` (`pesquisa_id`);

UPDATE `usuarios`
   SET `pesquisa_id` = (SELECT `id` FROM `pesquisas` WHERE `numero` = 1)
 WHERE `pesquisa_id` IS NULL;

-- ---------------------------------------------------------------------------
-- 4) LISTA DE BLOQUEIO
--    Guarda a IDENTIDADE da pessoa, nao o registro. Continua valendo mesmo
--    que o eleitor seja apagado, mude de fiscal ou troque de telefone.
--    Chave forte: numero do titulo. Depois CPF. Telefone + nome so AVISA,
--    porque familias dividem o mesmo numero (PERMITIR_TELEFONE_DUPLICADO).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bloqueios` (
  `id`              INT(11)      NOT NULL AUTO_INCREMENT,
  `numero_titulo`   VARCHAR(15)           DEFAULT NULL,
  `cpf`             VARCHAR(14)           DEFAULT NULL,
  `telefone`        VARCHAR(20)           DEFAULT NULL,
  `nome`            VARCHAR(150) NOT NULL,
  `nome_chave`      VARCHAR(150) NOT NULL COMMENT 'nome sem acento, minusculo, para comparacao',
  `motivo`          VARCHAR(40)  NOT NULL,
  `detalhe`         VARCHAR(255)          DEFAULT NULL,
  `eleitor_id`      INT(11)               DEFAULT NULL,
  `pesquisa_id`     INT(11)               DEFAULT NULL,
  `criado_por`      INT(11)               DEFAULT NULL,
  `criado_por_nome` VARCHAR(150)          DEFAULT NULL,
  `criado_em`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ativo`           TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '0 = bloqueio suspenso pela supervisao',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bloqueio_titulo` (`numero_titulo`),
  KEY `idx_bloqueio_cpf`   (`cpf`),
  KEY `idx_bloqueio_tel`   (`telefone`),
  KEY `idx_bloqueio_nome`  (`nome_chave`),
  KEY `idx_bloqueio_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5) HISTORICO PERMANENTE DO ELEITOR
--    Sem chave estrangeira de proposito: e um LIVRO DE REGISTRO. Mesmo que o
--    eleitor, o fiscal ou a rodada sumam, a linha do historico continua legivel
--    porque guarda o nome de todo mundo por extenso (snapshot).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `eleitores_historico` (
  `id`                 INT(11)      NOT NULL AUTO_INCREMENT,
  `eleitor_id`         INT(11)               DEFAULT NULL,
  `eleitor_nome`       VARCHAR(150) NOT NULL,
  `eleitor_telefone`   VARCHAR(20)           DEFAULT NULL,
  `eleitor_titulo`     VARCHAR(15)           DEFAULT NULL,
  `evento`             VARCHAR(30)  NOT NULL COMMENT 'excluido | reativado | remanejado | recuperado | bloqueio_suspenso',
  `motivo`             VARCHAR(40)           DEFAULT NULL,
  `detalhe`            VARCHAR(255)          DEFAULT NULL,
  `fiscal_origem_id`   INT(11)               DEFAULT NULL,
  `fiscal_origem_nome` VARCHAR(150)          DEFAULT NULL,
  `fiscal_destino_id`  INT(11)               DEFAULT NULL,
  `fiscal_destino_nome`VARCHAR(150)          DEFAULT NULL,
  `pesquisa_id`        INT(11)               DEFAULT NULL,
  `pesquisa_numero`    INT(11)               DEFAULT NULL,
  `usuario_id`         INT(11)               DEFAULT NULL,
  `usuario_nome`       VARCHAR(150)          DEFAULT NULL,
  `criado_em`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hist_eleitor`  (`eleitor_id`),
  KEY `idx_hist_evento`   (`evento`),
  KEY `idx_hist_pesquisa` (`pesquisa_id`),
  KEY `idx_hist_data`     (`criado_em`),
  KEY `idx_hist_titulo`   (`eleitor_titulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6) HISTORICO DE CONTATO (ligacoes)
--    E daqui que nasce a exclusao: 3 "nao atendeu" viram sugestao de inativar,
--    1 "numero inexistente" ja justifica a saida.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contatos` (
  `eleitor_id`   INT(11)      NOT NULL,
  `id`           INT(11)      NOT NULL AUTO_INCREMENT,
  `pesquisa_id`  INT(11)               DEFAULT NULL,
  `usuario_id`   INT(11)               DEFAULT NULL,
  `usuario_nome` VARCHAR(150)          DEFAULT NULL,
  `canal`        VARCHAR(20)  NOT NULL DEFAULT 'ligacao' COMMENT 'ligacao | whatsapp | presencial',
  `resultado`    VARCHAR(30)  NOT NULL COMMENT 'atendeu | nao_atendeu | numero_inexistente | caixa_postal | recusou | remarcar',
  `observacao`   VARCHAR(255)          DEFAULT NULL,
  `criado_em`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contato_eleitor`   (`eleitor_id`),
  KEY `idx_contato_pesquisa`  (`pesquisa_id`),
  KEY `idx_contato_resultado` (`resultado`),
  KEY `idx_contato_data`      (`criado_em`),
  KEY `idx_contato_usuario`   (`usuario_id`),
  CONSTRAINT `fk_contato_eleitor` FOREIGN KEY (`eleitor_id`)
    REFERENCES `eleitores` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 7) PRESTACAO DE CONTAS: registra a versao 2.5
-- ---------------------------------------------------------------------------
INSERT INTO `versoes` (`versao`, `titulo`, `resumo`, `lancada_em`, `origem`)
VALUES ('2.5',
        'Rodadas de pesquisa, exclusao com historico e lista de bloqueio',
        'Depois da primeira rodada de ligacoes o sistema passou a tratar quem nao atende, quem nao existe e quem declarou voto em outro candidato. Ninguem mais e apagado: sai da lista de trabalho, fica no historico e, quando o motivo e definitivo, nao pode ser recadastrado por nenhum fiscal. Cada eleitor e cada fiscal agora mostram em qual pesquisa entraram.',
        '2026-08-08', 'registrada')
ON DUPLICATE KEY UPDATE `titulo` = VALUES(`titulo`), `resumo` = VALUES(`resumo`),
                        `lancada_em` = VALUES(`lancada_em`), `origem` = 'registrada';

DELETE FROM `versao_itens`
 WHERE `versao_id` = (SELECT `id` FROM `versoes` WHERE `versao` = '2.5');

INSERT INTO `versao_itens` (`versao_id`, `tipo`, `descricao`, `ordem`)
SELECT v.`id`, x.`tipo`, x.`descricao`, x.`ordem` FROM `versoes` v JOIN (
  SELECT 'novo'     AS tipo, 'Rodadas de pesquisa: cada eleitor e cada fiscal mostra se entrou na 1a, 2a, 3a pesquisa.' AS descricao, 0 AS ordem
  UNION ALL SELECT 'novo',     'Tela de Excluidos com o motivo da saida, quem excluiu, quando e em qual rodada.', 1
  UNION ALL SELECT 'novo',     'Lista de bloqueio: quem votou em outro candidato, pediu para sair ou faleceu nao pode ser recadastrado.', 2
  UNION ALL SELECT 'novo',     'Historico de ligacoes por eleitor (atendeu, nao atendeu, numero inexistente, recusou).', 3
  UNION ALL SELECT 'novo',     'Relatorio de Exclusoes por motivo, por fiscal, por coordenador e por rodada.', 4
  UNION ALL SELECT 'novo',     'Relatorio Comparativo de Pesquisas: base bruta, base viva e perdas de cada rodada.', 5
  UNION ALL SELECT 'novo',     'Tela de gestao das rodadas de pesquisa (abrir, encerrar e ativar).', 6
  UNION ALL SELECT 'novo',     'Manual do sistema dentro do proprio painel, com busca e impressao.', 7
  UNION ALL SELECT 'melhoria', 'Eleitor excluido deixou de ocupar vaga no limite de 25 do fiscal.', 8
  UNION ALL SELECT 'melhoria', 'Excluido pode ser editado e remanejado de um fiscal para outro sem voltar para a lista ativa.', 9
  UNION ALL SELECT 'melhoria', 'Apenas supervisao e master podem reativar um eleitor excluido.', 10
  UNION ALL SELECT 'melhoria', 'Recuperacao dos eleitores que haviam sido apagados antes desta versao, a partir dos backups.', 11
  UNION ALL SELECT 'correcao', 'Exclusao deixou de apagar o registro do banco (DELETE), evitando perda definitiva de dados.', 12
) x WHERE v.`versao` = '2.5';

-- ============================================================================
-- FIM
-- ============================================================================
