<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * routes/web.php
 * --------------------------------------------------------------
 * Mapeamento de rotas do sistema.
 * Formato: 'METODO /caminho' => 'Controller@acao'
 * --------------------------------------------------------------
 */

return [
    // Auth
    'GET /'            => 'AuthController@login',
    'GET /login'       => 'AuthController@login',
    'POST /login'      => 'AuthController@autenticar',
    'GET /logout'      => 'AuthController@logout',

    // Cadastro publico via link de indicacao (sem login)
    'GET /cadastro'                 => 'CadastroController@form',
    'POST /cadastro/salvar'         => 'CadastroController@salvar',
    'GET /cadastro/info-secao'      => 'CadastroController@infoSecao',
    'GET /cadastro/secoes-por-zona' => 'CadastroController@secoesPorZona',

    // Colinha da campanha (publica, sem login): candidatos + simulador de urna
    'GET /colinha'     => 'ColinhaController@index',

    // Dashboard
    'GET /dashboard'   => 'DashboardController@index',

    // Mapa RA - Inteligencia territorial Maceio
    'GET /mapa-ra'     => 'MapaRaController@index',

    // Indicacoes (mural de campanha + link de indicacao + acompanhamento)
    'GET /indicacoes'                     => 'IndicacaoController@index',
    'POST /indicacoes/publicar'           => 'IndicacaoController@publicar',
    'POST /indicacoes/publicacao/remover' => 'IndicacaoController@removerPublicacao',

    // Usuarios
    'GET /usuarios'           => 'UsuarioController@index',
    'GET /usuarios/form'      => 'UsuarioController@form',
    'POST /usuarios/salvar'   => 'UsuarioController@salvar',
    'POST /usuarios/inativar' => 'UsuarioController@inativar',
    'POST /usuarios/reativar' => 'UsuarioController@reativar',

    // Eleitores
    'GET /eleitores'                 => 'EleitorController@index',
    'GET /eleitores/form'            => 'EleitorController@form',
    'POST /eleitores/salvar'         => 'EleitorController@salvar',
    'POST /eleitores/status'         => 'EleitorController@atualizarStatus',
    'POST /eleitores/remover'        => 'EleitorController@remover',
    'GET /eleitores/info-secao'      => 'EleitorController@infoSecao',
    'GET /eleitores/secoes-por-zona' => 'EleitorController@secoesPorZona',
    'GET /eleitores/checar-telefone' => 'EleitorController@checarTelefone',
    // Exclusao logica: /remover ficou apontando para /excluir por compatibilidade
    // (a rota antiga apagava o registro; agora exige motivo e mantem o historico).
    'POST /eleitores/excluir'   => 'EleitorController@excluir',
    'POST /eleitores/reativar'  => 'EleitorController@reativar',
    'POST /eleitores/remanejar' => 'EleitorController@remanejar',
    'POST /eleitores/contato'   => 'EleitorController@registrarContato',
    'POST /eleitores/aptidao'   => 'EleitorController@aptidao',
    'POST /eleitores/tse'       => 'EleitorController@conferenciaTse',
    'POST /eleitores/biometria' => 'EleitorController@biometria',
    'GET /eleitores/ficha'      => 'EleitorController@ficha',

    // Excluidos e lista de bloqueio
    'GET /excluidos'            => 'ExclusaoController@index',
    'GET /bloqueios'            => 'ExclusaoController@bloqueios',
    'POST /bloqueios/suspender' => 'ExclusaoController@suspenderBloqueio',

    // Rodadas de pesquisa (1a, 2a, 3a...)
    'GET /pesquisas'         => 'PesquisaController@index',
    'POST /pesquisas/salvar' => 'PesquisaController@salvar',
    'POST /pesquisas/ativar' => 'PesquisaController@ativar',

    // Manual do sistema
    'GET /manual' => 'ManualController@index',

    // Relatorios
    'GET /relatorios'           => 'RelatorioController@index',
    'GET /relatorios/desempenho'=> 'RelatorioController@desempenho',
    // Acompanhamento do progresso dos fiscais (andamento no periodo + metas)
    'GET /relatorios/progresso'      => 'RelatorioController@progresso',
    'POST /relatorios/progresso/meta'=> 'RelatorioController@salvarMeta',
    'GET /relatorios/csv'       => 'RelatorioController@exportarCsv',
    'GET /relatorios/imprimir'  => 'RelatorioController@imprimir',
    'GET /relatorios/pesquisa'  => 'RelatorioController@pesquisa',
    'GET /relatorios/mapa'      => 'RelatorioController@mapa',
    'GET /relatorios/fora-maceio' => 'RelatorioController@foraDeMaceio',
    'GET /relatorios/contatos-fiscais' => 'RelatorioController@contatosFiscais',
    'GET /relatorios/exclusoes'        => 'RelatorioController@exclusoes',
    'GET /relatorios/pesquisas'        => 'RelatorioController@comparativoPesquisas',
    'GET /relatorios/ligacoes'         => 'RelatorioController@ligacoes',
    'GET /relatorios/ficha-completa'        => 'RelatorioController@fichaCompleta',
    'GET /relatorios/ficha-completa/estado' => 'RelatorioController@fichaCompletaEstado',
    // Retorno do atalho "Preencher no TSE": a leitura da tela do TSE volta
    // pelo endereco (primeira parte, com sessao), a pessoa confere e confirma.
    'GET /relatorios/tse-retorno'        => 'TseScriptController@retorno',
    'POST /relatorios/tse-retorno'       => 'TseScriptController@aplicarRetorno',
    'GET /relatorios/tse-script'         => 'TseScriptController@tela',
    'GET /relatorios/tse-script/arquivo' => 'TseScriptController@arquivo',

    // Apuracao de votos (resultado oficial do TSE dos candidatos da campanha, so leitura)
    'GET /apuracao' => 'ApuracaoController@index',

    // Projecao de corte: planejamento com limite de eleitores por fiscal (so leitura)
    'GET /projecao-corte' => 'ProjecaoCorteController@index',

    // ---- Area master: painel da API (sessao web) ----
    'GET /api'                => 'ApiController@index',
    'POST /api/token/gerar'   => 'ApiController@gerarToken',
    'POST /api/token/revogar' => 'ApiController@revogarToken',

    // ---- API REST v1 (autenticada por token Bearer, sem sessao) ----
    // O roteador casa a URL exata: os parametros vao por query string
    // (?id=&pagina=), nao por caminho.
    'GET /api/v1/ping'         => 'ApiController@v1Ping',
    'GET /api/v1/eleitores'    => 'ApiController@v1Eleitores',
    'POST /api/v1/eleitores'   => 'ApiController@v1CriarEleitor',
    'GET /api/v1/usuarios'     => 'ApiController@v1Usuarios',
    'GET /api/v1/estatisticas' => 'ApiController@v1Estatisticas',

    // Conferencia no TSE: fila de trabalho e entrada de resultados.
    // Existem para AUTOMATIZAR a conferencia sem o sistema precisar saber
    // como ela foi feita (ver ApiController).
    'GET /api/v1/tse/fila'      => 'ApiController@v1TseFila',
    'POST /api/v1/tse/resultado'=> 'ApiController@v1TseResultado',

    // ---- Area master: versoes (prestacao de contas) ----
    'GET /versoes'          => 'VersaoController@index',
    'POST /versoes/salvar'  => 'VersaoController@salvar',
    'POST /versoes/remover' => 'VersaoController@remover',
];
