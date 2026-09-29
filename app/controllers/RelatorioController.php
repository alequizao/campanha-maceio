<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/RelatorioController.php
 * --------------------------------------------------------------
 * Tela de relatorios + exportacao CSV.
 * --------------------------------------------------------------
 */

class RelatorioController extends Controller
{
    public function index(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','fiscal']);

        $usuarioModel = new Usuario();
        $liderancas = $usuarioModel->listarLiderancas($user);
        $delegados  = $usuarioModel->listarDelegados();
        $bairros    = (new Bairro())->listar();
        $regioes    = (new Regiao())->listar();
        $zonas      = (new Zona())->listar();
        $secoes     = (new Eleitor())->listarSecoes($user);

        // Macrorregioes (RAs) do mapa estrategico, para o card de "Relatorio por Mapa"
        $ras = MapaRaController::dadosRas()['ras'];

        $this->view('relatorios/index', [
            'usuario'    => $user,
            'liderancas' => $liderancas,
            'delegados'  => $delegados,
            'bairros'    => $bairros,
            'regioes'    => $regioes,
            'zonas'      => $zonas,
            'secoes'     => $secoes,
            'ras'        => $ras,
        ]);
    }

    /**
     * RELATORIO DE EXCLUSOES.
     *
     * Responde as perguntas que apareceram depois da primeira rodada de
     * ligacoes: quantos sairam, por que sairam, de qual fiscal, de qual
     * coordenador e em qual rodada. E a prova documental do trabalho e das
     * correcoes - por isso mostra tambem a proporcao (perdas sobre o total
     * do fiscal), que e o numero que realmente compara pessoas diferentes.
     */
    public function exclusoes(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','admin_eleitores']);

        $filtros = [
            'pesquisa_id'  => $_GET['pesquisa_id']  ?? '',
            'motivo_saida' => $_GET['motivo_saida'] ?? '',
        ];

        $this->view('relatorios/exclusoes', [
            'usuario'   => $user,
            'resumo'    => (new Eleitor())->resumoExclusoes($user, $filtros),
            'pesquisas' => (new Pesquisa())->listar(),
            'motivos'   => motivos_saida(),
            'filtros'   => $filtros,
            'gerado_em' => date('d/m/Y H:i'),
        ]);
    }

    /**
     * COMPARATIVO DE PESQUISAS.
     * Coloca as rodadas lado a lado: o que cada uma cadastrou, o que sobrou
     * viva, o que se perdeu e quantas ligacoes foram feitas. Mostra tambem
     * cada fiscal por rodada - e assim que se ve quem entrou na 1a, quem
     * entrou na 2a e o que cada um produziu.
     */
    public function comparativoPesquisas(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador']);

        $this->view('relatorios/pesquisas-comparativo', [
            'usuario'     => $user,
            'comparativo' => (new Pesquisa())->comparativo(),
            'por_fiscal'  => (new Eleitor())->porFiscalPorPesquisa($user),
            'gerado_em'   => date('d/m/Y H:i'),
        ]);
    }

    /**
     * RELATORIO DE LIGACOES.
     * Produtividade de contato por fiscal na rodada escolhida: quantas
     * tentativas, quantas viraram conversa e quantos numeros nao existem.
     */
    public function ligacoes(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador']);

        $pesquisaModel = new Pesquisa();
        $pesquisaId    = (int)($_GET['pesquisa_id'] ?? 0) ?: null;

        $contato = new Contato();
        $this->view('relatorios/ligacoes', [
            'usuario'    => $user,
            'por_fiscal' => $contato->porFiscal($pesquisaId),
            'totais'     => $contato->totaisPorResultado($pesquisaId),
            'pesquisas'  => $pesquisaModel->listar(),
            'pesquisa_id'=> $pesquisaId,
            'gerado_em'  => date('d/m/Y H:i'),
        ]);
    }

    /**
     * Relatorio de DESEMPENHO (ranking de coordenadores e fiscais).
     * Supervisao ve todos; coordenador ve apenas seus fiscais.
     */
    public function desempenho(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador']);
        $usuarioModel = new Usuario();

        if ($user['tipo'] === 'coordenador') {
            $fiscais       = $usuarioModel->rankingFiscais((int)$user['id']);
            $coordenadores = [];
        } else {
            $fiscais       = $usuarioModel->rankingFiscais();
            $coordenadores = $usuarioModel->rankingCoordenadores();
        }

        $this->view('relatorios/desempenho', [
            'usuario'       => $user,
            'fiscais'       => $fiscais,
            'coordenadores' => $coordenadores,
            'gerado_em'     => date('d/m/Y H:i'),
        ]);
    }

    /**
     * Relatorio "CONTATOS DOS FISCAIS".
     *
     * Agenda telefonica: o administrador escolhe um coordenador e recebe
     * a lista de todos os fiscais dele com os telefones, para que a
     * equipe entre em contato. Sem coordenador selecionado, lista todos
     * os fiscais agrupados por coordenador.
     *
     * Parametros via GET:
     *   - delegado_id (opcional): id do coordenador.
     *   - inativos (opcional, "1"): inclui fiscais desativados.
     *   - formato (opcional): "excel" (.xls), "csv" ou "pdf" (folha de
     *     impressao que abre a caixa "Salvar como PDF" do navegador).
     *     O servidor nao tem wkhtmltopdf/shell_exec liberados no PHP do
     *     vhost, entao o PDF sai pelo proprio navegador - mesmo padrao
     *     dos demais relatorios do sistema.
     *   - csv (legado, "1"): equivale a formato=csv.
     */
    public function contatosFiscais(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador']);
        $usuarioModel = new Usuario();

        // Coordenador so enxerga a propria equipe
        if ($user['tipo'] === 'coordenador') {
            $coordId = (int)$user['id'];
        } else {
            $coordId = isset($_GET['delegado_id']) ? (int)$_GET['delegado_id'] : 0;
        }
        $incluirInativos = ($_GET['inativos'] ?? '') === '1';

        $fiscais = $usuarioModel->contatosFiscais($coordId, !$incluirInativos);

        // ---- Telefones REPETIDOS -------------------------------------------
        // A conferencia e feita na base INTEIRA de fiscais, nao so no filtro:
        // dois fiscais de coordenadores diferentes usando o mesmo numero e
        // justamente o caso que precisa aparecer. Normaliza para DDD + 8
        // ultimos digitos, para que (82) 98871-7072 e (82) 8871-7072 (mesmo
        // numero digitado com e sem o nono digito) contem como iguais.
        $chaveTel = function ($tel): string {
            $d = preg_replace('/\D+/', '', (string)$tel);
            if ($d === '') return '';
            if (strlen($d) > 10) $d = substr($d, 0, strlen($d) - 9) . substr($d, -8);
            return $d;
        };
        $todosFiscais = $usuarioModel->contatosFiscais(0, !$incluirInativos);
        $porNumero = [];
        foreach ($todosFiscais as $t) {
            $k = $chaveTel($t['telefone']);
            if ($k === '') continue;
            $porNumero[$k][] = [
                'id'          => (int)$t['id'],
                'nome'        => $t['nome'],
                'telefone'    => $t['telefone'],
                'coordenador' => $t['coordenador_nome'] ?: '(sem coordenador)',
                'ativo'       => (int)$t['ativo'],
            ];
        }
        // Numeros usados por mais de um fiscal
        $repetidos = array_values(array_filter($porNumero, fn($l) => count($l) > 1));
        usort($repetidos, fn($a, $b) => count($b) <=> count($a));

        // Marca cada fiscal da lista exibida
        $comRepetido = 0;
        foreach ($fiscais as &$f) {
            $k = $chaveTel($f['telefone']);
            $f['tel_repetido']  = false;
            $f['tel_iguais']    = [];
            $f['tel_do_coord']  = ($k !== '' && $k === $chaveTel($f['coordenador_telefone'] ?? ''));
            if ($k !== '' && count($porNumero[$k] ?? []) > 1) {
                $f['tel_repetido'] = true;
                $comRepetido++;
                foreach ($porNumero[$k] as $o) {
                    if ($o['id'] !== (int)$f['id']) $f['tel_iguais'][] = $o;
                }
            }
        }
        unset($f);

        // Coluna "Eleitores": a caixa de selecao na tela manda sem_eleitores=1
        // e a coluna some da tela, do PDF e das exportacoes.
        $semEleitores = ($_GET['sem_eleitores'] ?? '') === '1';

        $formato = strtolower(trim((string)($_GET['formato'] ?? '')));
        if ($formato === '' && ($_GET['csv'] ?? '') === '1') {
            $formato = 'csv'; // compatibilidade com o link antigo
        }

        // Exportacao CSV / Excel (mesma lista, mesmos filtros)
        if ($formato === 'csv' || $formato === 'excel') {
            $colunas = ['Coordenador','Fiscal','Telefone','Telefone repetido com','E-mail','Bairro','Cidade','Zona','Secao'];
            if (!$semEleitores) $colunas[] = 'Eleitores';
            $colunas[] = 'Situacao';
            $linhas  = [];
            foreach ($fiscais as $f) {
                $iguais = implode(' | ', array_map(
                    fn($o) => $o['nome'] . ' (' . $o['coordenador'] . ')',
                    $f['tel_iguais']
                ));
                $linha = [
                    $f['coordenador_nome'] ?: '(sem coordenador)',
                    $f['nome'],
                    $f['telefone'],
                    $iguais,
                    $f['email'],
                    $f['bairro'],
                    $f['cidade'],
                    $f['zona_eleitoral'],
                    $f['secao'],
                ];
                if (!$semEleitores) $linha[] = (int)$f['qtd_eleitores'];
                $linha[] = ((int)$f['ativo'] === 1 ? 'Ativo' : 'Inativo');
                $linhas[] = $linha;
            }
            $base = 'contatos_fiscais_' . date('Ymd_His');

            if ($formato === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $base . '.csv"');
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel abre acentuado certo
                fputcsv($out, $colunas, ';');
                foreach ($linhas as $l) {
                    fputcsv($out, $l, ';');
                }
                fclose($out);
                exit;
            }

            // Excel: planilha .xls em HTML (nativo do Excel/LibreOffice,
            // sem dependencia de biblioteca). Telefone vai como TEXTO para
            // o Excel nao comer o zero nem virar formula.
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $base . '.xls"');
            $titulo = 'Contatos dos Fiscais'
                    . ($coordId > 0 ? ' - ' . (($usuarioModel->buscarPorId($coordId)['nome'] ?? '')) : '')
                    . ' (' . date('d/m/Y H:i') . ')';
            echo "\xEF\xBB\xBF";
            echo '<html><head><meta charset="utf-8"></head><body>';
            echo '<table border="1" cellspacing="0" cellpadding="4">';
            echo '<tr><td colspan="' . count($colunas) . '" style="font-weight:bold;font-size:14px;">'
               . Controller::e($titulo) . '</td></tr>';
            echo '<tr>';
            foreach ($colunas as $c) {
                echo '<th style="background:#eee;font-weight:bold;">' . Controller::e($c) . '</th>';
            }
            echo '</tr>';
            foreach ($linhas as $l) {
                echo '<tr>';
                foreach ($l as $i => $v) {
                    // Telefone (col. 2) como texto para preservar formatacao
                    $style = ($i === 2) ? ' style="mso-number-format:\'\\@\';"' : '';
                    echo '<td' . $style . '>' . Controller::e((string)$v) . '</td>';
                }
                echo '</tr>';
            }
            echo '</table></body></html>';
            exit;
        }

        // Agrupa por coordenador (uma secao por coordenador na tela)
        $grupos = [];
        foreach ($fiscais as $f) {
            $chave = $f['coordenador_nome'] ?: '(sem coordenador)';
            if (!isset($grupos[$chave])) {
                $grupos[$chave] = [
                    'coordenador_nome'     => $chave,
                    'coordenador_telefone' => $f['coordenador_telefone'] ?? '',
                    'fiscais'              => [],
                ];
            }
            $grupos[$chave]['fiscais'][] = $f;
        }

        $semTelefone = 0;
        foreach ($fiscais as $f) {
            if (trim((string)$f['telefone']) === '') $semTelefone++;
        }

        $coordNome = '';
        foreach ($usuarioModel->listarDelegados() as $d) {
            if ((int)$d['id'] === $coordId) { $coordNome = $d['nome']; break; }
        }

        $dadosView = [
            'usuario'          => $user,
            'grupos'           => $grupos,
            'delegados'        => $usuarioModel->listarDelegados(),
            'delegado_id'      => $coordId,
            'coordenador_nome' => $coordNome,
            'incluir_inativos' => $incluirInativos,
            'total_fiscais'    => count($fiscais),
            'sem_telefone'     => $semTelefone,
            'com_repetido'     => $comRepetido,
            'repetidos'        => $repetidos,
            'gerado_em'        => date('d/m/Y H:i'),
            'sem_eleitores'    => $semEleitores,
        ];

        if ($this->ehAjax()) {
            // Filtro do relatorio sem recarregar: so o bloco de resultados.
            $this->view('relatorios/contatos-fiscais', $dadosView + ['ajax_parcial' => true], true);
            return;
        }

        if ($formato === 'pdf') {
            // Folha pronta para impressao; o navegador salva como PDF.
            $this->view('relatorios/contatos-fiscais-pdf', $dadosView, true);
            return;
        }

        $this->view('relatorios/contatos-fiscais', $dadosView);
    }

    /**
     * Relatorio "ELEITORES FORA DE MACEIO".
     *
     * Lista, por fiscal, os eleitores cuja ZONA/SECAO do titulo NAO e de
     * Maceio (conferido contra a base do TSE) - ou seja, gente que NAO
     * conta para a eleicao MUNICIPAL, so para estadual/federal. Mostra
     * tambem a quem cada fiscal esta vinculado (coordenador).
     *
     * Traz ainda um bloco separado com as zona/secao que NAO existem na
     * base do TSE (provavel erro de leitura do titulo).
     *
     * Parametros via GET:
     *   - lideranca_id (opcional): filtra um fiscal.
     *   - delegado_id  (opcional): filtra os fiscais de um coordenador.
     */
    public function foraDeMaceio(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','fiscal']);

        $filtros = [
            'lideranca_id' => $_GET['lideranca_id'] ?? '',
            'delegado_id'  => $_GET['delegado_id']  ?? '',
        ];

        $eleitorModel = new Eleitor();
        $usuarioModel = new Usuario();

        $dados   = $eleitorModel->foraDeMaceio($user, $filtros);
        $totais  = $eleitorModel->totaisPorFiscal($user, $filtros);
        $totalGeral = $eleitorModel->contar($user, $filtros);

        // Agrupa por fiscal, preservando o vinculo com o coordenador
        $grupos = [];
        foreach ($dados['fora'] as $e) {
            $fid = (int)$e['fiscal_id'];
            if (!isset($grupos[$fid])) {
                $grupos[$fid] = [
                    'fiscal_id'        => $fid,
                    'fiscal_nome'      => $e['fiscal_nome'],
                    'fiscal_telefone'  => $e['fiscal_telefone'],
                    'coordenador_nome' => $e['coordenador_nome'] ?: '(sem coordenador)',
                    'total_fiscal'     => $totais[$fid] ?? 0,
                    'eleitores'        => [],
                    'municipios'       => [],
                ];
            }
            $grupos[$fid]['eleitores'][] = $e;
            $mun = $e['tse_municipio'] ?: '?';
            $grupos[$fid]['municipios'][$mun] = ($grupos[$fid]['municipios'][$mun] ?? 0) + 1;
        }
        // Ordena por COORDENADOR e, dentro dele, quem tem mais eleitores fora
        uasort($grupos, function ($a, $b) {
            $c = strcasecmp($a['coordenador_nome'], $b['coordenador_nome']);
            if ($c !== 0) return $c;
            return count($b['eleitores']) <=> count($a['eleitores']);
        });

        // Resumo por COORDENADOR (quantos fiscais e quantos eleitores fora)
        $porCoordenador = [];
        foreach ($grupos as $g) {
            $nome = $g['coordenador_nome'];
            if (!isset($porCoordenador[$nome])) {
                $porCoordenador[$nome] = ['nome' => $nome, 'fiscais' => 0, 'fora' => 0, 'total' => 0];
            }
            $porCoordenador[$nome]['fiscais']++;
            $porCoordenador[$nome]['fora']  += count($g['eleitores']);
            $porCoordenador[$nome]['total'] += (int)$g['total_fiscal'];
        }
        uasort($porCoordenador, fn($a, $b) => $b['fora'] <=> $a['fora']);

        // Resumo por municipio (visao geral da campanha)
        $porMunicipio = [];
        foreach ($dados['fora'] as $e) {
            $mun = $e['tse_municipio'] ?: '?';
            $porMunicipio[$mun] = ($porMunicipio[$mun] ?? 0) + 1;
        }
        arsort($porMunicipio);

        // Rotulos dos filtros aplicados
        $filtrosLabel = [];
        if (!empty($filtros['lideranca_id'])) {
            foreach ($usuarioModel->listarLiderancas($user) as $l) {
                if ((int)$l['id'] === (int)$filtros['lideranca_id']) {
                    $filtrosLabel['Fiscal'] = $l['nome']; break;
                }
            }
        }
        if (!empty($filtros['delegado_id'])) {
            foreach ($usuarioModel->listarDelegados() as $d) {
                if ((int)$d['id'] === (int)$filtros['delegado_id']) {
                    $filtrosLabel['Coordenador'] = $d['nome']; break;
                }
            }
        }

        $this->view('relatorios/fora-maceio', [
            'usuario'       => $user,
            'grupos'          => $grupos,
            'sem_base'        => $dados['sem_base'],
            'por_municipio'   => $porMunicipio,
            'por_coordenador' => $porCoordenador,
            'total_fora'    => count($dados['fora']),
            'total_geral'   => $totalGeral,
            'liderancas'    => $usuarioModel->listarLiderancas($user),
            'delegados'     => $usuarioModel->listarDelegados(),
            'filtros'       => $filtros,
            'filtros_label' => $filtrosLabel,
            'gerado_em'     => date('d/m/Y H:i'),
        ]);
    }

    /**
     * Relatorio em formato print/PDF.
     * Renderiza uma view sem o layout padrao, com identidade visual,
     * graficos e tabelas. O proprio navegador (Ctrl+P / "Salvar como PDF")
     * gera o arquivo final - solucao portatil, sem dependencias externas.
     */
    public function imprimir(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','fiscal']);

        $filtros = [
            'nome'         => $_GET['nome']         ?? '',
            'bairro'       => $_GET['bairro']       ?? '',
            'cidade'       => $_GET['cidade']       ?? '',
            'zona'         => $_GET['zona']         ?? '',
            'secao'        => $_GET['secao']        ?? '',
            'lideranca_id' => $_GET['lideranca_id'] ?? '',
            'delegado_id'  => $_GET['delegado_id']  ?? '',
            'status'       => $_GET['status']       ?? '',
            'regiao_id'    => $_GET['regiao_id']    ?? '',
        ];

        $eleitorModel = new Eleitor();
        $stats        = $eleitorModel->estatisticas($user);

        // Cap da relacao detalhada: navegadores travam ao renderizar muitas
        // milhares de linhas + impressao. Acima disso, exibe so estatisticas/graficos.
        $MAX_DETALHE = 500;
        $totalEleitores = $eleitorModel->contar($user, $filtros);
        if ($totalEleitores > $MAX_DETALHE) {
            $eleitores = $eleitorModel->listarPaginado($user, $filtros, 1, $MAX_DETALHE)['itens'];
            $listaTruncada = true;
        } else {
            $eleitores = $eleitorModel->listar($user, $filtros);
            $listaTruncada = false;
        }

        // Resolve nomes para os filtros aplicados (legivel no relatorio)
        $filtrosLabel = [];
        if ($filtros['nome'])   $filtrosLabel['Nome contendo'] = $filtros['nome'];
        if ($filtros['cidade']) $filtrosLabel['Cidade']        = $filtros['cidade'];
        if ($filtros['bairro']) $filtrosLabel['Bairro']        = $filtros['bairro'];
        if ($filtros['zona'])   $filtrosLabel['Zona Eleitoral']= $filtros['zona'];
        if ($filtros['secao'])  $filtrosLabel['Secao']         = $filtros['secao'];
        if ($filtros['status']) $filtrosLabel['Status']        = ucfirst(str_replace('_',' ',$filtros['status']));
        $usuarioModel = new Usuario();
        if (!empty($filtros['lideranca_id'])) {
            foreach ($usuarioModel->listarLiderancas($user) as $l) {
                if ((int)$l['id'] === (int)$filtros['lideranca_id']) {
                    $filtrosLabel['Fiscal'] = $l['nome']; break;
                }
            }
        }
        if (!empty($filtros['delegado_id'])) {
            foreach ($usuarioModel->listarDelegados() as $d) {
                if ((int)$d['id'] === (int)$filtros['delegado_id']) {
                    $filtrosLabel['Delegado'] = $d['nome'];
                    // Inclui as RAs vinculadas ao delegado
                    $ras = $usuarioModel->regioesDetalhadasDoUsuario((int)$d['id']);
                    if (!empty($ras)) {
                        $filtrosLabel['RAs do Delegado'] =
                            implode(', ', array_map(fn($r) => $r['nome'], $ras));
                    }
                    break;
                }
            }
        }
        if (!empty($filtros['regiao_id'])) {
            foreach ((new Regiao())->listar() as $r) {
                if ((int)$r['id'] === (int)$filtros['regiao_id']) {
                    $filtrosLabel['Regiao'] = $r['nome']; break;
                }
            }
        }

        $this->view('relatorios/imprimir', [
            'usuario'          => $user,
            'stats'            => $stats,
            'eleitores'        => $eleitores,
            'filtros'          => $filtrosLabel,
            'gerado_em'        => date('d/m/Y H:i'),
            'total_eleitores'  => $totalEleitores,
            'lista_truncada'   => $listaTruncada,
            'max_detalhe'      => $MAX_DETALHE,
        ], true); // sem layout
    }

    /**
     * Folha "Resumo de Pesquisa" - documento operacional para telefonista.
     * Lista os eleitores de uma lideranca em formato de planilha de
     * acompanhamento de ligacoes (uma linha por eleitor, com colunas em
     * branco para Data / Forma de Contato / Tentativas / Resultado).
     *
     * Acessivel apenas para SUPERVISAO (relatorio operacional sensivel).
     *
     * Parametros via GET:
     *   - lideranca_id (opcional): se informado, gera apenas para essa
     *     lideranca; se ausente ou "todas", gera uma folha por lideranca
     *     ativa, com quebra de pagina entre cada uma.
     *   - linhas_extras (opcional, default 0): adiciona N linhas em branco
     *     no final de cada folha para anotacoes de ultima hora.
     *   - por_pagina (opcional, default 13): linhas por folha; afeta a
     *     quebra de pagina automatica quando uma lideranca tem muitos
     *     eleitores. 13 e o teto com 11mm por linha; acima disso o campo
     *     de comentario comeca a espremer. Limites: 4 a 40.
     */
    /**
     * PAINEL DE PESQUISA (rota /relatorios/pesquisa).
     *
     * Antes esta rota so cuspia a folha impressa. Agora ela e a tela de
     * trabalho da rodada:
     *
     *   1. MODO PAINEL (padrao) - lista os FISCAIS em cartoes, com quantos
     *      eleitores cada um tem e quantos ja foram contatados nesta rodada.
     *      Clicando em "Visualizar", a lista de eleitores daquele fiscal abre
     *      ali mesmo, com os botoes de ligar, WhatsApp e as marcacoes - que
     *      agora GRAVAM NO BANCO, nao mais so no aparelho.
     *   2. MODO IMPRESSAO (?modo=impressao) - a folha em papel de sempre.
     *
     * A busca por nome/telefone atravessa os dois niveis: digitando um nome,
     * aparecem os fiscais que tem alguem com aquele nome, ja abertos.
     */
    public function pesquisa(): void
    {
        // O FISCAL entra aqui - e ele quem faz as ligacoes. A tela era restrita
        // a supervisao quando so existia a folha impressa; manter assim deixaria
        // o dono do trabalho de fora da propria ferramenta.
        // Ele nao ve a equipe: listarLiderancas() devolve so ele mesmo e
        // listar() so os eleitores dele - a hierarquia continua valendo.
        $user = $this->requerTipo(['supervisao','coordenador','fiscal','admin_eleitores']);

        $modo = ($_GET['modo'] ?? '') === 'impressao' ? 'impressao' : 'painel';

        $filtros = [
            'lideranca_id' => isset($_GET['lideranca_id']) ? (int)$_GET['lideranca_id'] : 0,
            'delegado_id'  => isset($_GET['delegado_id'])  ? (int)$_GET['delegado_id']  : 0,
            'zona'         => trim((string)($_GET['zona']  ?? '')),
            'secao'        => trim((string)($_GET['secao'] ?? '')),
            'busca'        => trim((string)($_GET['busca'] ?? '')),
            'situacao'     => (string)($_GET['situacao'] ?? ''),   // '', 'pendente', 'contatado'
        ];

        $usuarioModel = new Usuario();
        $eleitorModel = new Eleitor();
        $contatoModel = new Contato();
        $pesquisaAtiva= (new Pesquisa())->ativa();

        // ------------------------------------------------ fiscais visiveis
        $todasLid = $usuarioModel->listarLiderancas($user);
        $alvos = array_values(array_filter($todasLid, function ($l) use ($filtros) {
            if ($filtros['lideranca_id'] > 0 && (int)$l['id'] !== $filtros['lideranca_id']) return false;
            if ($filtros['delegado_id']  > 0 && (int)($l['delegado_id'] ?? 0) !== $filtros['delegado_id']) return false;
            return true;
        }));

        $coordPorId = [];
        foreach ($usuarioModel->listarDelegados() as $c) {
            $coordPorId[(int)$c['id']] = $c['nome'];
        }
        $contatadosPorFiscal = $contatoModel->contatadosPorFiscal(
            $pesquisaAtiva ? (int)$pesquisaAtiva['id'] : null
        );

        // Fiscal cujo cartao ja deve abrir com a lista carregada: o que o
        // usuario pediu no filtro, ou o parametro ?abrir=ID do botao Visualizar.
        $abrir = (int)($_GET['abrir'] ?? 0);
        if ($filtros['lideranca_id'] > 0) {
            $abrir = $filtros['lideranca_id'];
        }
        // Busca por nome/telefone abre todos, senao o usuario nao ve o resultado.
        $buscando = $filtros['busca'] !== '';

        // ------------------------------------------- eleitores de cada fiscal
        $grupos = [];
        foreach ($alvos as $lid) {
            $idFiscal = (int)$lid['id'];
            $carregar = $buscando || $abrir === $idFiscal || $modo === 'impressao';

            $eleitores = [];
            if ($carregar) {
                $eleitores = $eleitorModel->listar($user, [
                    'lideranca_id' => $idFiscal,
                    'zona'         => $filtros['zona'],
                    'secao'        => $filtros['secao'],
                ]);

                // Busca por nome OU telefone, sem acento e sem mascara.
                if ($buscando) {
                    $termo    = self::chaveBusca($filtros['busca']);
                    $soDigito = preg_replace('/\\D/', '', $filtros['busca']);
                    $eleitores = array_values(array_filter($eleitores,
                        function ($e) use ($termo, $soDigito) {
                            if ($termo !== '' && strpos(self::chaveBusca($e['nome']), $termo) !== false) {
                                return true;
                            }
                            if ($soDigito !== '' && strlen($soDigito) >= 3) {
                                $tels = preg_replace('/\\D/', '', ($e['telefone'] ?? '') . ($e['telefone2'] ?? ''));
                                if (strpos($tels, $soDigito) !== false) return true;
                            }
                            return false;
                        }));
                }

                usort($eleitores, function ($a, $b) {
                    return strcmp(mb_strtolower($a['nome'], 'UTF-8'), mb_strtolower($b['nome'], 'UTF-8'));
                });

                // Ultimo contato de cada um, para o cartao ja abrir marcado.
                $ultimos = $contatoModel->ultimoDeVarios(array_column($eleitores, 'id'));
                foreach ($eleitores as &$e) {
                    $e['ultimo_contato'] = $ultimos[(int)$e['id']] ?? null;
                }
                unset($e);

                // Filtro de situacao: quem falta ligar x quem ja foi contatado.
                if ($filtros['situacao'] === 'pendente') {
                    $eleitores = array_values(array_filter($eleitores, fn($e) => empty($e['ultimo_contato'])));
                } elseif ($filtros['situacao'] === 'contatado') {
                    $eleitores = array_values(array_filter($eleitores, fn($e) => !empty($e['ultimo_contato'])));
                }

                // Na busca, fiscal sem nenhum resultado nao aparece na tela.
                if ($buscando && empty($eleitores)) {
                    continue;
                }
            }

            $grupos[] = [
                'id'          => $idFiscal,
                'lideranca'   => $lid['nome'],
                'telefone'    => $lid['telefone'] ?? '',
                'coordenador' => $coordPorId[(int)($lid['delegado_id'] ?? 0)] ?? '-',
                'total'       => (int)$lid['qtd_eleitores'],
                'contatados'  => $contatadosPorFiscal[$idFiscal] ?? 0,
                'carregado'   => $carregar,
                'eleitores'   => $eleitores,
            ];
        }

        // ------------------------------------------------ modo impressao
        if ($modo === 'impressao') {
            $linhasExtras = max(0, min(30, (int)($_GET['linhas_extras'] ?? 0)));
            $porPagina    = (int)($_GET['por_pagina'] ?? 13);
            if ($porPagina < 4 || $porPagina > 40) $porPagina = 13;

            $folhas = [];
            foreach ($grupos as $g) {
                if (empty($g['eleitores'])) {
                    $folhas[] = [
                        'coordenador' => $g['coordenador'], 'lideranca' => $g['lideranca'],
                        'lideranca_tel' => $g['telefone'], 'eleitores' => [],
                        'linhas_extras' => max($linhasExtras, $porPagina),
                        'pagina' => 1, 'total_paginas' => 1, 'numero_inicial' => 1,
                    ];
                    continue;
                }
                $blocos   = array_chunk($g['eleitores'], $porPagina);
                $totalPag = count($blocos);
                $numAtual = 1;
                foreach ($blocos as $i => $bloco) {
                    $folhas[] = [
                        'coordenador' => $g['coordenador'], 'lideranca' => $g['lideranca'],
                        'lideranca_tel' => $g['telefone'], 'eleitores' => $bloco,
                        'linhas_extras' => ($i === $totalPag - 1) ? $linhasExtras : 0,
                        'pagina' => $i + 1, 'total_paginas' => $totalPag,
                        'numero_inicial' => $numAtual,
                    ];
                    $numAtual += count($bloco);
                }
            }

            $this->view('relatorios/pesquisa', [
                'usuario'      => $user,
                'folhas'       => $folhas,
                'liderancas'   => $todasLid,
                'lideranca_id' => $filtros['lideranca_id'],
                'gerado_em'    => date('d/m/Y H:i'),
            ], true);
            return;
        }

        // ------------------------------------------------ modo painel
        $dados = [
            'usuario'    => $user,
            'grupos'     => $grupos,
            'liderancas' => $todasLid,
            'delegados'  => $usuarioModel->listarDelegados(),
            'zonas'      => $eleitorModel->listarZonasUsadas($user),
            'secoes'     => $eleitorModel->listarSecoes($user),
            'filtros'    => $filtros,
            'abrir'      => $abrir,
            'buscando'   => $buscando,
            'pesquisa'   => $pesquisaAtiva,
            'resultados' => resultados_contato(),
            'gerado_em'  => date('d/m/Y H:i'),
        ];

        if ($this->ehAjax()) {
            $this->view('relatorios/pesquisa-painel', $dados + ['ajax_parcial' => true], true);
            return;
        }
        $this->view('relatorios/pesquisa-painel', $dados);
    }

    /** Normaliza texto para busca: minusculo, sem acento e sem pontuacao. */
    private static function chaveBusca(string $txt): string
    {
        $t = mb_strtolower(trim($txt), 'UTF-8');
        $de = ['a','a','a','a','a','e','e','e','i','i','o','o','o','o','u','u','c','n'];
        $t = str_replace(
            ['\u{e1}','\u{e0}','\u{e2}','\u{e3}','\u{e4}','\u{e9}','\u{ea}','\u{eb}',
             '\u{ed}','\u{ef}','\u{f3}','\u{f4}','\u{f5}','\u{f6}','\u{fa}','\u{fc}',
             '\u{e7}','\u{f1}'],
            $de, $t);
        return preg_replace('/\s+/', ' ', $t);
    }

    public function mapa(): void
    {
        $user = $this->requerTipo(['supervisao']);

        $dados = MapaRaController::dadosRas();
        $ras   = $dados['ras'];

        $raId = isset($_GET['ra_id']) ? (int)$_GET['ra_id'] : 0;
        if ($raId > 0) {
            $ras = array_values(array_filter($ras, fn($r) => (int)$r['id'] === $raId));
            if (empty($ras)) {
                http_response_code(404);
                $this->view('errors/404', [], false);
                return;
            }
        }

        $this->view('relatorios/mapa', [
            'usuario'         => $user,
            'ras'             => $ras,
            'todas_ras'       => $dados['ras'],
            'ra_id'           => $raId,
            'total_tse'       => $dados['total_tse'],
            'total_secoes_tse'=> $dados['total_secoes_tse'],
            'total_cadastros' => $dados['total_cadastros'],
            'gerado_em'       => date('d/m/Y H:i'),
        ], true);
    }

    /**
     * FICHA COMPLETA DOS CADASTROS.
     *
     * O relatorio "sem corte": todos os campos de cada pessoa cadastrada -
     * nome, os dois telefones, CPF, numero do titulo, zona, secao, local de
     * votacao, quem cadastrou, em que rodada e o historico de exclusao. E a
     * tela onde a equipe confere titulo por titulo no site do TSE e marca o
     * resultado (ver conferenciaTse(), em EleitorController).
     *
     * CUIDADO COM PESO: a base tem milhares de cadastros e aqui cada linha
     * traz 30+ colunas. Por isso NADA carrega tudo de uma vez:
     *   - tela   -> um bloco por vez (keyset, botao "carregar mais");
     *   - CSV/Excel -> streaming, lendo do banco de 500 em 500 e mandando
     *     para o navegador na hora (memoria constante, sem travar servidor
     *     nem maquina de quem baixa).
     */
    public function fichaCompleta(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','fiscal','admin_eleitores']);

        $filtros = $this->filtrosFichaCompleta();
        $situacao = (string)($_GET['situacao'] ?? '1');

        $modelo  = new Eleitor();
        $formato = strtolower(trim((string)($_GET['formato'] ?? '')));

        // O alerta de titulo impossivel e calculado em PHP (digito
        // verificador), entao vira lista de ids antes de consultar a pagina.
        if (($filtros['alerta'] ?? '') === 'titulo') {
            $filtros['ids'] = $modelo->idsComTituloInvalido($user, $filtros);
        }

        if ($formato === 'csv' || $formato === 'excel') {
            $this->exportarFichaCompleta($modelo, $user, $filtros, $formato);
        }

        // ---- Tela: SO o primeiro bloco (o resto vem sob demanda) ------------
        $porBloco  = (int)($_GET['por_bloco'] ?? 100);
        $porBloco  = max(25, min(500, $porBloco));
        $antesDoId = (int)($_GET['antes_de'] ?? 0);

        $bloco  = $modelo->listarLote($user, $filtros, $antesDoId, $porBloco);
        $linhas = array_map([$this, 'linhaFichaCompleta'], $bloco);
        $ultimoId = $bloco ? (int)end($bloco)['id'] : 0;
        $temMais  = count($bloco) === $porBloco;

        // PADRAO AJAX PROGRESSIVO: o "carregar mais" pede SO as linhas novas.
        // Sem JS, o mesmo link abre a proxima pagina normalmente.
        if ($this->ehAjax()) {
            // Os contadores vao junto: filtrar, carregar mais ou marcar sao
            // as mesmas informacoes, e a tela nunca fica com placar velho.
            $this->json([
                'ok'        => true,
                'html'      => $this->viewParcial('relatorios/ficha-completa-linhas', [
                    'usuario' => $user,
                    'linhas'  => $linhas,
                    'colunas' => $this->colunasFichaCompleta(),
                ]),
                'ultimo_id' => $ultimoId,
                'tem_mais'  => $temMais,
                'qtd'       => count($linhas),
                'total'     => $modelo->contar($user, $filtros),
                'tse'       => $modelo->resumoConferenciaTse($user, $filtros),
                'alertas'   => $this->resumoAlertas($modelo, $user, $filtros),
            ]);
        }

        $usuarioModel = new Usuario();

        $this->view('relatorios/ficha-completa', [
            'usuario'    => $user,
            'colunas'    => $this->colunasFichaCompleta(),
            'linhas'     => $linhas,
            'ultimo_id'  => $ultimoId,
            'tem_mais'   => $temMais,
            'por_bloco'  => $porBloco,
            'antes_de'   => $antesDoId,
            'total'      => $modelo->contar($user, $filtros),
            'tse'        => $modelo->resumoConferenciaTse($user, $filtros),
            'alertas'    => $this->resumoAlertas($modelo, $user, $filtros),
            'filtros'    => $filtros,
            'situacao'   => $situacao,
            'liderancas' => $usuarioModel->listarLiderancas($user),
            'delegados'  => $usuarioModel->listarDelegados(),
            'bairros'    => (new Bairro())->listar(),
            'regioes'    => (new Regiao())->listar(),
            'zonas'      => (new Zona())->listar(),
            'pesquisas'  => (new Pesquisa())->listar(),
            'imprimir'   => ($formato === 'pdf'),
            'gerado_em'  => date('d/m/Y H:i'),
        ]);
    }

    /**
     * INSTALACAO DO SCRIPT DE CONFERENCIA (copia e cola).
     *
     * O caminho "clicar no link e a extensao instala" falha em varios
     * computadores - o Chrome novo exige Modo de Desenvolvedor ligado e as
     * vezes o navegador baixa o arquivo em vez de entregar para a extensao.
     * Esta tela mostra o codigo para colar, que funciona em todos os casos.
     */
    public function scriptConferencia(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','admin_eleitores']);

        $arquivo = dirname(__DIR__, 2) . '/public/assets/js/tse-conferencia.user.js';
        $codigo  = is_readable($arquivo) ? (string)file_get_contents($arquivo) : '';

        // A versao sai do proprio cabecalho do script: um lugar so para
        // manter, e a tela nunca anuncia versao diferente da que entrega.
        preg_match('/@version\s+([\d.]+)/', $codigo, $m);

        $this->view('relatorios/tse-script', [
            'usuario' => $user,
            'codigo'  => $codigo,
            'versao'  => $m[1] ?? '?',
        ]);
    }

    /**
     * ESTADO AO VIVO DA FICHA COMPLETA.
     *
     * Mais de uma pessoa confere ao mesmo tempo. Sem isto, duas pessoas
     * consultariam o mesmo titulo no TSE sem saber - trabalho dobrado - e a
     * tela mostraria placar velho.
     *
     * Recebe os ids que estao na tela de quem perguntou e devolve SO o
     * estado da conferencia de cada um (situacao, quando, por quem) mais os
     * contadores. E de proposito uma resposta magra: roda de tempos em
     * tempos, em varias maquinas, entao nao pode custar caro nem no banco
     * nem na rede - nada de HTML, nada de reler os cadastros inteiros.
     */
    public function fichaCompletaEstado(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','fiscal','admin_eleitores']);

        $ids = array_slice(array_filter(array_map(
            'intval', explode(',', (string)($_GET['ids'] ?? ''))
        )), 0, 1000);

        $modelo  = new Eleitor();
        $filtros = $this->filtrosFichaCompleta();
        if (($filtros['alerta'] ?? '') === 'titulo') {
            $filtros['ids'] = $modelo->idsComTituloInvalido($user, $filtros);
        }

        /* De proposito SEM os alertas da pre-conferencia: eles dependem do
           numero do titulo e da zona/secao, que ninguem muda enquanto
           confere - recalcular a cada 15s, vezes o numero de pessoas com a
           tela aberta, seria varrer a base inteira a toa. Os alertas so sao
           recalculados quando a lista e realmente recarregada/filtrada. */
        $this->json([
            'ok'    => true,
            'itens' => $ids ? $modelo->estadoConferenciaTse($ids, $user) : [],
            'total' => $modelo->contar($user, $filtros),
            'tse'   => $modelo->resumoConferenciaTse($user, $filtros),
        ]);
    }

    /**
     * Quantos cadastros ja caem em cada alerta da pre-conferencia. E o placar
     * que diz por onde a equipe deve comecar: o que tem alerta quase sempre e
     * erro de digitacao nosso, nao problema do eleitor.
     */
    private function resumoAlertas(Eleitor $modelo, array $user, array $filtros): array
    {
        // Mesma regra do placar: os contadores de alerta nao podem depender
        // do alerta/atalho que esta ligado, senao mudam de valor so por
        // trocar de aba e a pessoa perde a referencia do total.
        $semAlerta = $filtros;
        unset($semAlerta['alerta'], $semAlerta['ids'], $semAlerta['tse']);

        return [
            'titulo'      => count($modelo->idsComTituloInvalido($user, $semAlerta)),
            'secao'       => $modelo->contar($user, $semAlerta + ['alerta' => 'secao']),
            'fora_maceio' => $modelo->contar($user, $semAlerta + ['alerta' => 'fora_maceio']),
            'biometria'   => $modelo->contarBiometriaPendente($user, $semAlerta),
        ];
    }

    /** Filtros da ficha completa - um lugar so, usado por tela e exportacao. */
    private function filtrosFichaCompleta(): array
    {
        $filtros = [
            'nome'         => trim((string)($_GET['nome'] ?? '')),
            'bairro'       => $_GET['bairro']       ?? '',
            'cidade'       => $_GET['cidade']       ?? '',
            'zona'         => $_GET['zona']         ?? '',
            'secao'        => $_GET['secao']        ?? '',
            'lideranca_id' => $_GET['lideranca_id'] ?? '',
            'delegado_id'  => $_GET['delegado_id']  ?? '',
            'status'       => $_GET['status']       ?? '',
            'regiao_id'    => $_GET['regiao_id']    ?? '',
            'pesquisa_id'  => $_GET['pesquisa_id']  ?? '',
            'tse'          => $_GET['tse']          ?? '',
            'alerta'       => $_GET['alerta']       ?? '',
            'bio'          => $_GET['bio']          ?? '',
        ];

        // Situacao: 1 = so quem esta valendo (padrao), 0 = so excluidos,
        // 'todos' = a base inteira, com historico.
        $situacao = (string)($_GET['situacao'] ?? '1');
        if (!in_array($situacao, ['1','0','todos'], true)) $situacao = '1';
        $filtros['ativo'] = $situacao === 'todos' ? 'todos' : (int)$situacao;

        return $filtros;
    }

    /** Cabecalho da ficha completa (tela e exportacao usam o mesmo). */
    private function colunasFichaCompleta(): array
    {
        return [
            'ID','Nome','Telefone 1','Telefone 2','CPF','Numero do titulo',
            'Endereco','Bairro','Cidade','Zona','Secao','Local de votacao',
            'Status','Vota estadual','Vota federal','Situacao',
            'Conferencia TSE','Conferido em','Conferido por','Observacao da conferencia',
            'Biometria',
            'Motivo da saida','Detalhe da saida','Excluido em','Excluido por',
            'Rodada da saida','Bloqueado','Reativado em','Origem do registro',
            'Rodada do cadastro','Fiscal','Coordenador','Observacoes','Cadastrado em',
        ];
    }

    /** Converte um registro do banco na linha da ficha completa. */
    private function linhaFichaCompleta(array $e): array
    {
        static $rotuloStatus = ['confirmado' => 'Confirmado', 'indeciso' => 'Indeciso', 'nao_apto' => 'Nao apto'];
        $sn = fn($v) => ((int)$v === 1 ? 'Sim' : 'Nao');
        $dt = fn($v) => $v ? date('d/m/Y H:i', strtotime($v)) : '';

        return [
            (int)$e['id'],
            $e['nome'],
            $e['telefone'],
            $e['telefone2'] ?? '',
            $e['cpf'] ?? '',
            $e['numero_titulo'] ?? '',
            $e['endereco'] ?? '',
            $e['bairro'] ?? '',
            $e['cidade'] ?? '',
            $e['zona_eleitoral'],
            $e['secao'],
            $e['local_votacao'] ?? '',
            $rotuloStatus[$e['status']] ?? $e['status'],
            $sn($e['estadual']),
            $sn($e['federal']),
            ((int)$e['ativo'] === 1 ? 'Na base' : 'Excluido'),
            rotulo_tse($e['tse_situacao'] ?? null),
            $dt($e['tse_conferido_em'] ?? null),
            $e['tse_conferido_por_nome'] ?? '',
            $e['tse_observacao'] ?? '',
            rotulo_biometria($e['tse_biometria'] ?? null),
            ((int)$e['ativo'] === 1 ? '' : rotulo_motivo($e['motivo_saida'] ?? null)),
            $e['motivo_detalhe'] ?? '',
            $dt($e['excluido_em'] ?? null),
            $e['excluido_por_nome'] ?? '',
            !empty($e['excluido_pesquisa_numero']) ? ('Pesquisa ' . $e['excluido_pesquisa_numero']) : '',
            $sn($e['bloqueado']),
            $dt($e['reativado_em'] ?? null),
            $e['origem_registro'] ?? '',
            !empty($e['pesquisa_numero']) ? ('Pesquisa ' . $e['pesquisa_numero']) : '',
            $e['lideranca_nome'] ?? '',
            $e['delegado_nome'] ?? '',
            trim(preg_replace('/\s+/', ' ', (string)($e['observacoes'] ?? ''))),
            $dt($e['created_at']),
            // Cru, usado so pela tela (botoes de conferencia) - nunca exportado.
            '_tse'     => $e['tse_situacao'] ?? null,
            '_bio'     => $e['tse_biometria'] ?? null,
            '_alertas' => $this->alertasFichaCompleta($e),
        ];
    }

    /**
     * PRE-CONFERENCIA (sem sair do sistema): o que da para saber do cadastro
     * antes de alguem abrir o site do TSE. Sai daqui a fila de prioridade -
     * quem tem alerta e quem precisa de consulta de verdade.
     */
    private function alertasFichaCompleta(array $e): array
    {
        $alertas = [];

        $t = checar_titulo_eleitoral($e['numero_titulo'] ?? null);
        if (!$t['valido']) {
            $alertas[] = ['cor' => '#C8102E', 'texto' => 'Título impossível', 'ajuda' => $t['motivo']];
        } elseif ($t['motivo'] !== '') { // valido, mas de outro estado
            $alertas[] = ['cor' => '#0033A0', 'texto' => 'Título de outro estado', 'ajuda' => $t['motivo']];
        }

        // Zona/secao conferida contra a base oficial do TSE ja importada.
        if (empty($e['tse_municipio'])) {
            $alertas[] = ['cor' => '#F0A202', 'texto' => 'Zona/seção inexistente',
                          'ajuda' => 'A zona ' . $e['zona_eleitoral'] . ' seção ' . $e['secao']
                                   . ' nao existe na base do TSE - provavel erro de leitura do titulo.'];
        } elseif (mb_strtoupper((string)$e['tse_municipio']) !== 'MACEIÓ') {
            $alertas[] = ['cor' => '#0033A0', 'texto' => 'Vota em ' . $e['tse_municipio'],
                          'ajuda' => 'A zona/secao pertence a ' . $e['tse_municipio']
                                   . ': nao vota na eleicao municipal de Maceio.'];
        }

        return $alertas;
    }

    /**
     * Exporta a ficha completa em STREAMING.
     * Le do banco de 500 em 500 e escreve direto na saida, dando flush a cada
     * bloco: o PHP nunca segura a base inteira e o download comeca na hora,
     * em vez de o navegador ficar esperando (parecendo travado).
     */
    private function exportarFichaCompleta(Eleitor $modelo, array $user, array $filtros, string $formato): void
    {
        $colunas = $this->colunasFichaCompleta();
        $nExport = count($colunas); // a coluna '_tse' fica de fora da exportacao
        $base    = 'cadastros_ficha_completa_' . date('Ymd_His');

        // Sem limite de tempo e sem buffer: exportacao longa nao pode morrer
        // no meio nem acumular megabytes na memoria do servidor.
        @set_time_limit(0);
        while (ob_get_level() > 0) { ob_end_clean(); }

        if ($formato === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $base . '.csv"');
            header('X-Accel-Buffering: no');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel abre acentuado certo
            fputcsv($out, $colunas, ';');
            $i = 0;
            foreach ($modelo->percorrer($user, $filtros, 500) as $e) {
                fputcsv($out, array_slice(array_values($this->linhaFichaCompleta($e)), 0, $nExport), ';');
                if ((++$i % 500) === 0) flush();
            }
            fclose($out);
            exit;
        }

        // Excel: planilha .xls em HTML (nativo do Excel/LibreOffice, sem
        // biblioteca). Telefone, CPF, titulo, zona e secao vao como TEXTO
        // para o Excel nao comer o zero a esquerda.
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $base . '.xls"');
        header('X-Accel-Buffering: no');
        $texto = [2,3,4,5,9,10];
        echo "\xEF\xBB\xBF";
        echo '<html><head><meta charset="utf-8"></head><body>';
        echo '<table border="1" cellspacing="0" cellpadding="4"><tr>';
        foreach ($colunas as $c) {
            echo '<th style="background:#eee;font-weight:bold;">' . Controller::e($c) . '</th>';
        }
        echo '</tr>';
        $i = 0;
        foreach ($modelo->percorrer($user, $filtros, 500) as $e) {
            $linha = array_slice(array_values($this->linhaFichaCompleta($e)), 0, $nExport);
            echo '<tr>';
            foreach ($linha as $c => $v) {
                $style = in_array($c, $texto, true) ? ' style="mso-number-format:\'\\@\';"' : '';
                echo '<td' . $style . '>' . Controller::e((string)$v) . '</td>';
            }
            echo '</tr>';
            if ((++$i % 500) === 0) flush();
        }
        echo '</table></body></html>';
        exit;
    }

    /** Exporta CSV respeitando os filtros */
    public function exportarCsv(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','fiscal']);

        $filtros = [
            'nome'         => $_GET['nome']         ?? '',
            'bairro'       => $_GET['bairro']       ?? '',
            'cidade'       => $_GET['cidade']       ?? '',
            'zona'         => $_GET['zona']         ?? '',
            'secao'        => $_GET['secao']        ?? '',
            'lideranca_id' => $_GET['lideranca_id'] ?? '',
            'delegado_id'  => $_GET['delegado_id']  ?? '',
            'status'       => $_GET['status']       ?? '',
            'regiao_id'    => $_GET['regiao_id']    ?? '',
        ];

        $eleitores = (new Eleitor())->listar($user, $filtros);

        $filename = 'eleitores_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');

        // BOM para compatibilidade com Excel (UTF-8)
        fwrite($out, "\xEF\xBB\xBF");

        // Cabecalho
        fputcsv($out, [
            'ID','Nome','Telefone 1','Telefone 2','CPF','Endereco','Bairro','Cidade',
            'Zona','Secao','Local de Votacao','Status','Fiscal','Delegado','Observacoes','Cadastrado em'
        ], ';');

        foreach ($eleitores as $e) {
            fputcsv($out, [
                $e['id'],
                $e['nome'],
                $e['telefone'],
                $e['telefone2'] ?? '',
                $e['cpf'],
                $e['endereco'],
                $e['bairro'],
                $e['cidade'],
                $e['zona_eleitoral'],
                $e['secao'],
                $e['local_votacao'] ?? '',
                $e['status'],
                $e['lideranca_nome'],
                $e['delegado_nome'] ?? '',
                $e['observacoes'],
                $e['created_at'],
            ], ';');
        }
        fclose($out);
        exit;
    }

    /**
     * PROGRESSO DOS FISCAIS.
     *
     * Relatorio de ACOMPANHAMENTO (o ranking mostra o acumulado; aqui o
     * que importa e o andamento): quanto cada fiscal cadastrou no periodo
     * escolhido, media por dia, dias parado, meta e projecao.
     *
     * GET:
     *   - periodo: 7 | 15 | 30 | tudo | personalizado (padrao 15)
     *   - ini, fim: usados quando periodo=personalizado (Y-m-d)
     *   - coordenador_id: filtra a equipe (supervisao)
     *   - situacao: todos | ativos (padrao) | parados | sem_meta
     *   - formato: csv (baixa a planilha) ou imprimir
     */
    public function progresso(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','master']);
        $usuarioModel = new Usuario();

        $periodo = $_GET['periodo'] ?? '15';
        $hoje    = date('Y-m-d');
        if ($periodo === 'personalizado') {
            $ini = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['ini'] ?? '') ? $_GET['ini'] : date('Y-m-d', strtotime('-14 days'));
            $fim = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fim'] ?? '') ? $_GET['fim'] : $hoje;
            if ($ini > $fim) { [$ini, $fim] = [$fim, $ini]; }
        } elseif ($periodo === 'tudo') {
            $ini = '2000-01-01'; $fim = $hoje;
        } else {
            $dias = in_array($periodo, ['7','15','30','60','90'], true) ? (int)$periodo : 15;
            $periodo = (string)$dias;
            $ini = date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
            $fim = $hoje;
        }

        // Coordenador so enxerga a propria equipe.
        if ($user['tipo'] === 'coordenador') {
            $coordId = (int)$user['id'];
        } else {
            $coordId = isset($_GET['coordenador_id']) ? (int)$_GET['coordenador_id'] : 0;
        }

        $fiscais    = $usuarioModel->progressoFiscais($coordId ?: null, $ini, $fim);
        $porDia     = $usuarioModel->progressoPorDia($coordId ?: null, $ini, $fim);
        $porDiaFisc = $usuarioModel->progressoPorDiaFiscal($coordId ?: null, $ini, $fim);

        // Dias corridos do periodo (para media/dia e projecao).
        $iniReal = ($periodo === 'tudo' && $porDia) ? array_key_first($porDia) : $ini;
        $diasPeriodo = max(1, (int)((strtotime($fim) - strtotime($iniReal)) / 86400) + 1);

        // Linha do tempo sem buracos (para o grafico de barras).
        $serie = [];
        for ($d = strtotime($iniReal); $d <= strtotime($fim); $d += 86400) {
            $k = date('Y-m-d', $d);
            $serie[$k] = $porDia[$k] ?? 0;
        }
        if (count($serie) > 90) { $serie = array_slice($serie, -90, null, true); }

        // Enriquece cada fiscal com os numeros calculados.
        foreach ($fiscais as &$f) {
            $f['dias_sem_cadastrar'] = $f['ultimo_cadastro']
                ? (int)floor((strtotime($hoje . ' 23:59:59') - strtotime($f['ultimo_cadastro'])) / 86400)
                : null;
            $f['media_dia']  = round(((int)$f['no_periodo']) / $diasPeriodo, 1);
            $f['media_ativo']= ((int)$f['dias_ativos']) > 0 ? round(((int)$f['no_periodo']) / (int)$f['dias_ativos'], 1) : 0;
            $meta = (int)$f['meta'];
            $f['falta']   = $meta > 0 ? max(0, $meta - (int)$f['total']) : null;
            $f['pct_meta']= $meta > 0 ? min(100, (int)round((int)$f['total'] / $meta * 100)) : null;
            // Projecao: mantendo o ritmo do periodo, quantos dias ate a meta.
            $f['dias_para_meta'] = ($meta > 0 && $f['media_dia'] > 0 && $f['falta'] > 0)
                ? (int)ceil($f['falta'] / $f['media_dia']) : null;
            $f['serie'] = $porDiaFisc[(int)$f['id']] ?? [];
            // Situacao do ritmo, para o farol da linha.
            if ((int)$f['no_periodo'] > 0)          $f['ritmo'] = 'ativo';
            elseif ((int)$f['total'] > 0)           $f['ritmo'] = 'parado';
            else                                    $f['ritmo'] = 'sem_cadastro';
        }
        unset($f);

        // Filtro de situacao.
        $situacao = $_GET['situacao'] ?? 'todos';
        if ($situacao === 'ativos') {
            $fiscais = array_values(array_filter($fiscais, fn($f) => $f['ritmo'] === 'ativo'));
        } elseif ($situacao === 'parados') {
            $fiscais = array_values(array_filter($fiscais, fn($f) => $f['ritmo'] !== 'ativo'));
        } elseif ($situacao === 'sem_meta') {
            $fiscais = array_values(array_filter($fiscais, fn($f) => (int)$f['meta'] === 0));
        }

        // Totais do cabecalho.
        $tot = [
            'fiscais'    => count($fiscais),
            'ativos'     => count(array_filter($fiscais, fn($f) => $f['ritmo'] === 'ativo')),
            'parados'    => count(array_filter($fiscais, fn($f) => $f['ritmo'] !== 'ativo')),
            'no_periodo' => array_sum(array_map(fn($f) => (int)$f['no_periodo'], $fiscais)),
            'total'      => array_sum(array_map(fn($f) => (int)$f['total'], $fiscais)),
            'confirmados'=> array_sum(array_map(fn($f) => (int)$f['confirmados'], $fiscais)),
            'meta'       => array_sum(array_map(fn($f) => (int)$f['meta'], $fiscais)),
            'dias'       => $diasPeriodo,
        ];
        $tot['media_dia'] = round($tot['no_periodo'] / $diasPeriodo, 1);
        $tot['pct_meta']  = $tot['meta'] > 0 ? min(100, (int)round($tot['total'] / $tot['meta'] * 100)) : null;

        // Exportacao em planilha (mesmo padrao dos outros relatorios).
        if (($_GET['formato'] ?? '') === 'csv') {
            $this->progressoCsv($fiscais, $ini, $fim);
            return;
        }

        $this->view('relatorios/progresso', [
            'usuario'       => $user,
            'fiscais'       => $fiscais,
            'serie'         => $serie,
            'totais'        => $tot,
            'periodo'       => $periodo,
            'ini'           => $ini,
            'fim'           => $fim,
            'situacao'      => $situacao,
            'coordenador_id'=> $coordId,
            'coordenadores' => $user['tipo'] === 'coordenador' ? [] : $usuarioModel->listarDelegados(),
            'gerado_em'     => date('d/m/Y H:i'),
        ]);
    }

    /** Planilha do relatorio de progresso (CSV com BOM, abre no Excel). */
    private function progressoCsv(array $fiscais, string $ini, string $fim): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="progresso-fiscais-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Fiscal','Coordenador','Telefone','No periodo','Total','Confirmados','Excluidos',
                       'Meta','% da meta','Falta','Media/dia','Dias ativos','Dias sem cadastrar','Ultimo cadastro','Situacao'], ';');
        foreach ($fiscais as $f) {
            fputcsv($out, [
                $f['nome'], $f['coordenador_nome'] ?? '', $f['telefone'] ?? '',
                (int)$f['no_periodo'], (int)$f['total'], (int)$f['confirmados'], (int)$f['excluidos'],
                (int)$f['meta'], $f['pct_meta'] === null ? '' : $f['pct_meta'] . '%',
                $f['falta'] === null ? '' : (int)$f['falta'],
                str_replace('.', ',', (string)$f['media_dia']), (int)$f['dias_ativos'],
                $f['dias_sem_cadastrar'] === null ? '' : (int)$f['dias_sem_cadastrar'],
                $f['ultimo_cadastro'] ? date('d/m/Y H:i', strtotime($f['ultimo_cadastro'])) : '',
                $f['ritmo'] === 'ativo' ? 'Em atividade' : ($f['ritmo'] === 'parado' ? 'Parado' : 'Sem cadastro'),
            ], ';');
        }
        fclose($out);
    }

    /**
     * Define a meta de cadastros (individual ou para a equipe inteira).
     * So supervisao/master mexem na meta de todos; coordenador so na
     * propria equipe.
     */
    public function salvarMeta(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','master']);
        $this->verificarCsrf();
        $usuarioModel = new Usuario();
        $meta = (int)($_POST['meta'] ?? 0);
        $volta = $_POST['voltar'] ?? (BASE_URL . '/relatorios/progresso');

        if (($_POST['alvo'] ?? '') === 'todos') {
            $coordId = $user['tipo'] === 'coordenador' ? (int)$user['id']
                     : (int)($_POST['coordenador_id'] ?? 0);
            $usuarioModel->definirMetaGeral($meta, $coordId ?: null);
        } else {
            $usuarioModel->definirMeta((int)($_POST['fiscal_id'] ?? 0), $meta);
        }
        header('Location: ' . $volta);
        exit;
    }

}
