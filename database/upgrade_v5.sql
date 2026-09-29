-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- =====================================================================
-- UPGRADE V5 - Regioes Administrativas de Maceio (RA-1 a RA-8)
-- =====================================================================
-- Substitui as regioes "genericas" de AL pelas 8 RAs oficiais
-- de Maceio com seus bairros corretos.
-- =====================================================================

USE `politica`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `bairros`;
TRUNCATE TABLE `regioes`;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `regioes` (`id`, `nome`, `cor`, `descricao`) VALUES
(1, 'RA-1 Orla',            '#0EA5E9', 'Orla urbana e turistica: Pajucara, Ponta Verde, Jatiuca, Mangabeiras, Poco, Jaragua e Ponta da Terra.'),
(2, 'RA-2 Centro',          '#8B5CF6', 'Centro e regiao lagunar: Centro, Prado, Trapiche da Barra, Ponta Grossa, Levada, Vergel do Lago e Pontal da Barra.'),
(3, 'RA-3 Parte Alta',      '#F59E0B', 'Parte alta: Farol, Pitanguinha, Pinheiro, Gruta de Lourdes, Canaa, Santo Amaro, Jardim Petropolis e Ouro Preto.'),
(4, 'RA-4 Bebedouro',       '#10B981', 'Bebedouro e norte interna: Bebedouro, Bom Parto, Cha da Jaqueira, Cha de Bebedouro, Mutange, Fernao Velho, Rio Novo, Petropolis e Santa Amelia.'),
(5, 'RA-5 Jacintinho',      '#EF4444', 'Jacintinho e adjacencias: Jacintinho, Feitosa, Barro Duro, Serraria e Sao Jorge.'),
(6, 'RA-6 Benedito Bentes', '#F97316', 'Benedito Bentes e Antares.'),
(7, 'RA-7 Tabuleiro',       '#6366F1', 'Tabuleiro do Martins, Cidade Universitaria, Clima Bom, Santos Dumont e Santa Lucia.'),
(8, 'RA-8 Litoral Norte',   '#14B8A6', 'Litoral norte: Cruz das Almas, Jacarecica, Garca Torta, Guaxuma, Riacho Doce, Pescaria e Ipioca.');

-- =====================================================================
-- Bairros de Maceio por RA
-- =====================================================================
INSERT INTO `bairros` (`nome`, `cidade`, `regiao_id`) VALUES
-- RA-1
('Pajucara',          'Maceio', 1),
('Ponta Verde',       'Maceio', 1),
('Jatiuca',           'Maceio', 1),
('Mangabeiras',       'Maceio', 1),
('Poco',              'Maceio', 1),
('Jaragua',           'Maceio', 1),
('Ponta da Terra',    'Maceio', 1),
-- RA-2
('Centro',            'Maceio', 2),
('Prado',             'Maceio', 2),
('Trapiche da Barra', 'Maceio', 2),
('Ponta Grossa',      'Maceio', 2),
('Levada',            'Maceio', 2),
('Vergel do Lago',    'Maceio', 2),
('Pontal da Barra',   'Maceio', 2),
-- RA-3
('Farol',             'Maceio', 3),
('Pitanguinha',       'Maceio', 3),
('Pinheiro',          'Maceio', 3),
('Gruta de Lourdes',  'Maceio', 3),
('Canaa',             'Maceio', 3),
('Santo Amaro',       'Maceio', 3),
('Jardim Petropolis', 'Maceio', 3),
('Ouro Preto',        'Maceio', 3),
-- RA-4
('Bebedouro',         'Maceio', 4),
('Bom Parto',         'Maceio', 4),
('Cha da Jaqueira',   'Maceio', 4),
('Cha de Bebedouro',  'Maceio', 4),
('Mutange',           'Maceio', 4),
('Fernao Velho',      'Maceio', 4),
('Rio Novo',          'Maceio', 4),
('Petropolis',        'Maceio', 4),
('Santa Amelia',      'Maceio', 4),
-- RA-5
('Jacintinho',        'Maceio', 5),
('Feitosa',           'Maceio', 5),
('Barro Duro',        'Maceio', 5),
('Serraria',          'Maceio', 5),
('Sao Jorge',         'Maceio', 5),
-- RA-6
('Benedito Bentes',   'Maceio', 6),
('Antares',           'Maceio', 6),
-- RA-7
('Tabuleiro do Martins', 'Maceio', 7),
('Cidade Universitaria', 'Maceio', 7),
('Clima Bom',         'Maceio', 7),
('Santos Dumont',     'Maceio', 7),
('Santa Lucia',       'Maceio', 7),
-- RA-8
('Cruz das Almas',    'Maceio', 8),
('Jacarecica',        'Maceio', 8),
('Garca Torta',       'Maceio', 8),
('Guaxuma',           'Maceio', 8),
('Riacho Doce',       'Maceio', 8),
('Pescaria',          'Maceio', 8),
('Ipioca',            'Maceio', 8);
