-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- SISTEMA DE GESTAO DE CAMPANHA POLITICA - MACEIO
-- Banco: politica | Usuario: politica | Senha: politica
-- Charset: utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `politica`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `politica`;

-- Garante criacao limpa em re-execucoes
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `tags_eleitor`;
DROP TABLE IF EXISTS `tags`;
DROP TABLE IF EXISTS `eleitores`;
DROP TABLE IF EXISTS `bairros`;
DROP TABLE IF EXISTS `zonas`;
DROP TABLE IF EXISTS `regioes`;
DROP TABLE IF EXISTS `usuarios`;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- TABELA: usuarios
-- Hierarquia: supervisao > delegado > fiscal
-- =====================================================================
CREATE TABLE `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `senha` VARCHAR(255) NOT NULL COMMENT 'Hash gerado por password_hash()',
    `tipo` ENUM('supervisao','delegado','fiscal') NOT NULL,
    `delegado_id` INT NULL COMMENT 'Aplicavel para tipo fiscal',
    `telefone` VARCHAR(20) NULL,
    -- Endereco completo (fiscal)
    `cep` VARCHAR(9) NULL,
    `logradouro` VARCHAR(180) NULL,
    `numero` VARCHAR(20) NULL,
    `complemento` VARCHAR(120) NULL,
    `bairro` VARCHAR(120) NULL,
    `cidade` VARCHAR(120) NULL DEFAULT 'Maceio',
    `estado` VARCHAR(2) NULL DEFAULT 'AL',
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_tipo` (`tipo`),
    INDEX `idx_delegado` (`delegado_id`),
    INDEX `idx_ativo` (`ativo`),
    CONSTRAINT `fk_usuario_delegado`
        FOREIGN KEY (`delegado_id`) REFERENCES `usuarios`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABELA: regioes
-- Regioes geograficas de campanha (com identidade visual por cor HEX)
-- =====================================================================
CREATE TABLE `regioes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(100) NOT NULL,
    `cor` VARCHAR(7) NOT NULL DEFAULT '#0033A0' COMMENT 'Cor HEX para mapa/relatorios',
    `descricao` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABELA: bairros
-- =====================================================================
CREATE TABLE `bairros` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(120) NOT NULL,
    `cidade` VARCHAR(120) NOT NULL,
    `regiao_id` INT NULL,
    INDEX `idx_cidade` (`cidade`),
    INDEX `idx_regiao` (`regiao_id`),
    CONSTRAINT `fk_bairro_regiao`
        FOREIGN KEY (`regiao_id`) REFERENCES `regioes`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABELA: zonas (zonas eleitorais)
-- =====================================================================
CREATE TABLE `zonas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `numero` VARCHAR(10) NOT NULL,
    `cidade` VARCHAR(120) NOT NULL,
    UNIQUE KEY `uq_zona_cidade` (`numero`, `cidade`),
    INDEX `idx_zona_cidade` (`cidade`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABELA: eleitores
-- Telefone unico (regra de negocio) | Vinculado a um fiscal
-- =====================================================================
CREATE TABLE `eleitores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(150) NOT NULL,
    `telefone` VARCHAR(20) NOT NULL COMMENT 'Telefone primario - duplicidade PERMITIDA (familias dividem o mesmo numero); ver PERMITIR_TELEFONE_DUPLICADO em config/config.php',
    `telefone2` VARCHAR(20) NULL COMMENT 'Telefone secundario (opcional)',
    `cpf` VARCHAR(14) NULL,
    `numero_titulo` VARCHAR(15) NULL COMMENT 'Numero do titulo de eleitor (somente digitos)',
    `endereco` VARCHAR(255) NULL,
    `bairro` VARCHAR(120) NULL,
    `cidade` VARCHAR(120) NULL DEFAULT 'Maceio',
    `zona_eleitoral` VARCHAR(10) NOT NULL,
    `secao` VARCHAR(10) NOT NULL,
    `local_votacao` VARCHAR(255) NULL COMMENT 'Auto-preenchido a partir da base TSE',
    `lideranca_id` INT NOT NULL,
    `status` ENUM('confirmado','indeciso','nao_apto') NOT NULL DEFAULT 'indeciso',
    `estadual` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Vota estadual (sim=1)',
    `federal` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Vota federal (sim=1)',
    `observacoes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_lideranca` (`lideranca_id`),
    INDEX `idx_bairro` (`bairro`),
    INDEX `idx_cidade` (`cidade`),
    INDEX `idx_zona` (`zona_eleitoral`),
    INDEX `idx_numero_titulo` (`numero_titulo`),
    INDEX `idx_created` (`created_at`),
    INDEX `idx_estadual` (`estadual`),
    INDEX `idx_federal` (`federal`),
    INDEX `idx_status` (`status`),
    INDEX `idx_nome` (`nome`),
    CONSTRAINT `fk_eleitor_lideranca`
        FOREIGN KEY (`lideranca_id`) REFERENCES `usuarios`(`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- TABELAS DE TAGS (extra: tags de eleitores)
-- =====================================================================
CREATE TABLE `tags` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(60) NOT NULL UNIQUE,
    `cor` VARCHAR(7) NOT NULL DEFAULT '#C8102E'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tags_eleitor` (
    `eleitor_id` INT NOT NULL,
    `tag_id` INT NOT NULL,
    PRIMARY KEY (`eleitor_id`, `tag_id`),
    CONSTRAINT `fk_te_eleitor` FOREIGN KEY (`eleitor_id`) REFERENCES `eleitores`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_te_tag`     FOREIGN KEY (`tag_id`)     REFERENCES `tags`(`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DADOS INICIAIS (SEED)
-- =====================================================================

-- Usuario administrador padrao
-- Email: admin@politica.com  | Senha: admin123
-- Hash gerado com password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO `usuarios` (`nome`, `email`, `senha`, `tipo`, `delegado_id`, `telefone`, `ativo`) VALUES
('Administrador',     'admin@politica.com',     '$2y$10$ck8XSwgWmcXzy03CIdK1suNhCnbm86e4OR4SqFK0jfdkscPTPJ56i', 'supervisao',  NULL, '82999990000', 1),
-- Senha: 123456 (para os exemplos abaixo)
('Gil Delegado',      'gil@politica.com',       '$2y$10$hAbYIA5jSH3E39Ft15uPiuWiO.zSNybIsXYJEH3sY8VjqPSXu2YG6', 'delegado', NULL, '82988880001', 1),
('Maria Fiscal',      'maria@politica.com',     '$2y$10$hAbYIA5jSH3E39Ft15uPiuWiO.zSNybIsXYJEH3sY8VjqPSXu2YG6', 'fiscal',   2,    '82977770002', 1),
('Joao Fiscal',       'joao@politica.com',      '$2y$10$hAbYIA5jSH3E39Ft15uPiuWiO.zSNybIsXYJEH3sY8VjqPSXu2YG6', 'fiscal',   2,    '82977770003', 1),
('Carla Fiscal',      'carla.fiscal@politica.com','$2y$10$hAbYIA5jSH3E39Ft15uPiuWiO.zSNybIsXYJEH3sY8VjqPSXu2YG6', 'fiscal',  2,    '82977770004', 1);

-- Regioes Administrativas (RAs) oficiais de Maceio
INSERT INTO `regioes` (`id`, `nome`, `cor`, `descricao`) VALUES
(1, 'RA-1 Orla',            '#0EA5E9', 'Orla urbana e turistica: Pajucara, Ponta Verde, Jatiuca, Mangabeiras, Poco, Jaragua e Ponta da Terra.'),
(2, 'RA-2 Centro',          '#8B5CF6', 'Centro e regiao lagunar: Centro, Prado, Trapiche da Barra, Ponta Grossa, Levada, Vergel do Lago e Pontal da Barra.'),
(3, 'RA-3 Parte Alta',      '#F59E0B', 'Parte alta: Farol, Pitanguinha, Pinheiro, Gruta de Lourdes, Canaa, Santo Amaro, Jardim Petropolis e Ouro Preto.'),
(4, 'RA-4 Bebedouro',       '#10B981', 'Bebedouro e norte interna: Bebedouro, Bom Parto, Cha da Jaqueira, Cha de Bebedouro, Mutange, Fernao Velho, Rio Novo, Petropolis e Santa Amelia.'),
(5, 'RA-5 Jacintinho',      '#EF4444', 'Jacintinho e adjacencias: Jacintinho, Feitosa, Barro Duro, Serraria e Sao Jorge.'),
(6, 'RA-6 Benedito Bentes', '#F97316', 'Benedito Bentes e Antares.'),
(7, 'RA-7 Tabuleiro',       '#6366F1', 'Tabuleiro do Martins, Cidade Universitaria, Clima Bom, Santos Dumont e Santa Lucia.'),
(8, 'RA-8 Litoral Norte',   '#14B8A6', 'Litoral norte: Cruz das Almas, Jacarecica, Garca Torta, Guaxuma, Riacho Doce, Pescaria e Ipioca.');

-- Bairros de Maceio por Regiao Administrativa
INSERT INTO `bairros` (`nome`, `cidade`, `regiao_id`) VALUES
-- RA-1 Orla Urbana
('Pajucara','Maceio',1), ('Ponta Verde','Maceio',1), ('Jatiuca','Maceio',1),
('Mangabeiras','Maceio',1), ('Poco','Maceio',1), ('Jaragua','Maceio',1),
('Ponta da Terra','Maceio',1),
-- RA-2 Centro/Lagunar
('Centro','Maceio',2), ('Prado','Maceio',2), ('Trapiche da Barra','Maceio',2),
('Ponta Grossa','Maceio',2), ('Levada','Maceio',2), ('Vergel do Lago','Maceio',2),
('Pontal da Barra','Maceio',2),
-- RA-3 Central Elevada
('Farol','Maceio',3), ('Pitanguinha','Maceio',3), ('Pinheiro','Maceio',3),
('Gruta de Lourdes','Maceio',3), ('Canaa','Maceio',3), ('Santo Amaro','Maceio',3),
('Jardim Petropolis','Maceio',3), ('Ouro Preto','Maceio',3),
-- RA-4 Norte Interna
('Bebedouro','Maceio',4), ('Bom Parto','Maceio',4), ('Cha da Jaqueira','Maceio',4),
('Cha de Bebedouro','Maceio',4), ('Mutange','Maceio',4), ('Fernao Velho','Maceio',4),
('Rio Novo','Maceio',4), ('Petropolis','Maceio',4), ('Santa Amelia','Maceio',4),
-- RA-5 Densa Populosa
('Jacintinho','Maceio',5), ('Feitosa','Maceio',5), ('Barro Duro','Maceio',5),
('Serraria','Maceio',5), ('Sao Jorge','Maceio',5),
-- RA-6 Oeste
('Benedito Bentes','Maceio',6), ('Antares','Maceio',6),
-- RA-7 Expansao Urbana
('Tabuleiro do Martins','Maceio',7), ('Cidade Universitaria','Maceio',7),
('Clima Bom','Maceio',7), ('Santos Dumont','Maceio',7), ('Santa Lucia','Maceio',7),
-- RA-8 Litoral Norte
('Cruz das Almas','Maceio',8), ('Jacarecica','Maceio',8), ('Garca Torta','Maceio',8),
('Guaxuma','Maceio',8), ('Riacho Doce','Maceio',8), ('Pescaria','Maceio',8),
('Ipioca','Maceio',8);

-- Zonas eleitorais (apenas Maceio)
INSERT INTO `zonas` (`numero`, `cidade`) VALUES
('001', 'Maceio'), ('002', 'Maceio'), ('003', 'Maceio'),
('004', 'Maceio'), ('045', 'Maceio'), ('051', 'Maceio'),
('068', 'Maceio'), ('075', 'Maceio');

-- Tags iniciais
INSERT INTO `tags` (`nome`, `cor`) VALUES
('VIP',          '#C8102E'),
('Cabo Eleitoral','#0033A0'),
('Influenciador','#FFB81C'),
('Igreja',       '#6B4226'),
('Comerciante',  '#2E7D32');

-- Eleitores de exemplo (todos em Maceio)
INSERT INTO `eleitores`
    (`nome`, `telefone`, `endereco`, `bairro`, `cidade`, `zona_eleitoral`, `secao`, `lideranca_id`, `status`, `estadual`, `federal`, `observacoes`)
VALUES
('Carlos Silva',  '82991110001', 'Rua A, 123', 'Pajucara',  'Maceio', '001', '0123', 3, 'confirmado', 1, 1, 'Apoiador desde 2020'),
('Ana Santos',    '82991110002', 'Rua B, 456', 'Jatiuca',   'Maceio', '002', '0456', 3, 'indeciso',   1, 0, 'Aguardando reuniao'),
('Pedro Lima',    '82991110003', 'Rua C, 789', 'Farol',     'Maceio', '003', '0789', 4, 'confirmado', 0, 1, NULL);

SET FOREIGN_KEY_CHECKS = 1;
