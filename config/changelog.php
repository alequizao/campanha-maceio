<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * config/changelog.php
 * --------------------------------------------------------------
 * FONTE UNICA do historico de versoes. Para lancar uma versao,
 * basta acrescentar uma entrada AQUI (junto com APP_VERSION).
 * A aba /versoes cadastra sozinha o que ainda nao estiver no banco
 * (Versao::sincronizar). Versoes ja existentes nao sao alteradas.
 * Tipos de item: novo | melhoria | correcao
 * --------------------------------------------------------------
 */
return [
 ['3.1.0','Aba Apuração: votos do TSE de Samyra e André','2026-10-04','Apuração 100% do TSE por zona, seção, município e equipe.',[
  ['novo','Nova aba "Apuração" no menu: resumo, por zona, por seção, por município, equipe e fontes.'],
  ['novo','Votos de Samyra (52.204, 13ª, suplente) e André (36.535, 25º, suplente) direto do TSE, com link do boletim de urna.'],
  ['melhoria','Busca, filtros e planilha CSV nas seções.'],
  ['correcao','Busca por texto na apuração dava erro 500.']]],
 ['3.1.1','Balanço: os cadastrados votaram neles?','2026-10-04','Estimativa de cobertura por seção (voto é secreto).',[
  ['novo','Cobertura por seção no Resumo, nas Seções e na Equipe (com semáforo).']]],
 ['3.1.2','Todos os eleitores contam para os dois candidatos','2026-10-04',null,[
  ['melhoria','Balanço passa a considerar todos os eleitores ativos como aptos aos dois candidatos.']]],
 ['3.1.3','Faixa de veredito: eleito ou não eleito','2026-10-04',null,[
  ['novo','Resumo mostra se cada candidato foi eleito e a posição na suplência (Samyra 1ª do PSD, André 2º do MDB).']]],
 ['3.2.0','Selo da apuração em Eleitores','2026-10-04',null,[
  ['novo','Chips Samyra % e André % em cada eleitor, com o balanço da seção.'],
  ['novo','Filtro "Apuração da seção" (baixa cobertura, mais votos que cadastrados, sem boletim).']]],
 ['3.3.0','Mapa por região com dados da apuração','2026-10-05',null,[
  ['novo','Modo "Apuração (local de votação)" com 230 locais de Maceió, cores por cobertura, votos ou % válidos.'],
  ['correcao','Mapa-base voltou a carregar (OpenStreetMap).'],
  ['correcao','Cadastros por região divergiam; agora contam só ativos e casam por bairro.']]],
 ['3.3.1','Apuração: aba "Por eleitor"','2026-10-05',null,[
  ['novo','Lista de eleitores com o balanço da seção, filtros e planilha. Sem "votou/não votou" por pessoa (voto secreto).']]],
 ['3.4.0','Apuração no topo do Dashboard','2026-10-05',null,[
  ['novo','Bloco com Samyra e André: situação, votos, % válidos, posição e cobertura, respeitando a hierarquia.'],
  ['correcao','Cobertura de coordenador e fiscal saía inflada; agora usa só os cadastrados deles.']]],
 ['3.5.4','Tema claro corrigido: fontes, cores e contraste','2026-10-06','Visual 100% claro, com a fonte Inter em todas as telas.',[
  ['correcao','Fonte Inter agora carrega no login, cadastro e 404 e vem primeiro em todo o sistema.'],
  ['correcao','Modo escuro do aparelho não escurece mais o sistema: tema claro sempre.'],
  ['correcao','Contraste de azul, verde, vermelho, WhatsApp e cinzas ajustado para leitura (WCAG AA).'],
  ['melhoria','Login com fundo claro; barra do celular e ícone do app em branco.'],
  ['melhoria','Atualização forçada: o aplicativo baixa o visual novo sozinho.']]],
];
