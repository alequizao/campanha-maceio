<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * RELATORIOS - indice (redesenhado em 10/09/2026)
 * ---------------------------------------------------------------
 * Regras visuais desta tela (padrao Designi Alequizao):
 *  1. Selo "NOVO" so no relatorio mais recente. Se tudo e novo, nada e.
 *  2. Um card = um relatorio. O texto longo fica em "Como funciona"
 *     e os filtros em "Opcoes" - ambos abrem ao clicar (details).
 *  3. Botoes: azul cheio = acao principal do card; contorno = alternativa.
 *  4. Agrupado em secoes e com busca instantanea no topo.
 * ---------------------------------------------------------------
 * Variaveis: $usuario, $delegados, $liderancas, $zonas, $secoes,
 *            $bairros, $regioes, $ras
 */
$sup   = eh_supervisao($usuario);
$gestao = in_array($usuario['tipo'], ['supervisao','coordenador','master'], true);
$comExcl= in_array($usuario['tipo'], ['supervisao','coordenador','master','admin_eleitores'], true);

/**
 * Miniatura de exemplo do relatorio, mostrada dentro de "Como funciona".
 * As imagens sao prints reais gerados por /opt/menu-thumbs/prints-relatorios.js
 * (640px, JPEG leve). Carregam com loading="lazy": so baixam quando a pessoa
 * abre o bloco, entao nao pesam na abertura da tela.
 */
function _exemplo(string $slug, string $legenda = 'Exemplo da tela'): string {
    $rel = '/assets/prints/' . $slug . '.jpg';
    if (!file_exists(BASE_PATH . '/public' . $rel)) return '';
    $u = BASE_URL . $rel;
    return '<figure class="rel-exemplo">'
         . '<a href="' . $u . '" target="_blank" rel="noopener" title="Abrir em tamanho maior">'
         . '<img src="' . $u . '" alt="' . htmlspecialchars($legenda) . '" loading="lazy" decoding="async" width="640">'
         . '</a><figcaption>' . htmlspecialchars($legenda) . ' &middot; toque para ampliar</figcaption></figure>';
}

?>
<style>
/* Grade de cards: 2 colunas em telas largas, 1 no celular */
.rel-grade{display:grid;grid-template-columns:repeat(auto-fit,minmax(330px,1fr));gap:1rem;align-items:stretch;}
.rel-secao{margin:1.6rem 0 .7rem;display:flex;align-items:center;gap:.6rem;}
.rel-secao h2{font-size:.95rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:var(--cor-texto-sec);margin:0;}
.rel-secao span{flex:1;height:1px;background:var(--cor-borda);}
.rel-card{display:flex;flex-direction:column;gap:.55rem;}
.rel-card .rel-topo{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;}
.rel-card .rel-ic{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;font-size:.95rem;flex:0 0 auto;}
.rel-card h3{margin:0;font-size:1rem;font-weight:700;letter-spacing:-.01em;flex:1;min-width:0;}
.rel-card .rel-acoes{margin-top:auto;}
.rel-card .rel-resumo{margin:0;color:var(--cor-texto-sec);font-size:.86rem;}
.rel-card .rel-acoes{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.15rem;}
.rel-card .rel-extras{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;}
.rel-exemplo{margin:.9rem 0 0;}.rel-exemplo img{width:100%;height:auto;display:block;border-radius:10px;border:.5px solid var(--cor-borda);background:#fff;}.rel-exemplo figcaption{font-size:.72rem;color:var(--cor-texto-sec);margin-top:.35rem;text-align:center;}.rel-exemplo a:active img{opacity:.7;}
.rel-vazio{display:none;text-align:center;color:var(--cor-texto-sec);padding:2rem 0;}
@media(max-width:880px){.rel-grade{grid-template-columns:1fr;}}
</style>

<h1 class="al-page-title">Relatórios</h1>

<div class="al-busca-rapida">
    <i class="fa-solid fa-magnifying-glass"></i>
    <input type="search" id="relBusca" class="al-input" autocomplete="off"
           placeholder="Buscar relatório… (ex: ligações, fiscais, PDF)">
</div>
<p class="rel-vazio" id="relVazio"><i class="fa-solid fa-face-frown"></i> Nenhum relatório com esse nome.</p>

<?php /* ============ 1. TRABALHO DA RODADA ============ */ ?>
<div class="rel-secao"><h2>Trabalho da rodada</h2><span></span></div>
<div class="rel-grade">

    <div class="al-card rel-card" data-busca="painel de pesquisa ligar ligacoes rodada telefone celular offline">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e6f7ee;color:#1e9e57;"><i class="fa-solid fa-phone-volume"></i></div>
            <h3>Painel de pesquisa</h3>
        </div>
        <p class="rel-resumo">A tela de trabalho da rodada: abra o fiscal, toque no número para ligar e marque o que aconteceu.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/pesquisa" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-mobile-screen"></i> Abrir painel
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Tudo é gravado no sistema na hora e alimenta o relatório de ligações. Funciona sem internet:
                as marcações sobem sozinhas quando a conexão volta. Para o papel, use a <em>folha de pesquisa</em>.
                            <?= _exemplo('painel-pesquisa', 'O painel de trabalho da rodada') ?>
            </div>
        </details>
    </div>

<?php if ($sup): ?>
    <div class="al-card rel-card" data-busca="folha de pesquisa telefonista papel impressao pdf call center a4">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#fdecec;color:#d9433a;"><i class="fa-solid fa-file-lines"></i></div>
            <h3>Folha de pesquisa para telefonista</h3>
        </div>
        <p class="rel-resumo">A folha em papel, por fiscal, com os eleitores já preenchidos e espaço para anotar o resultado.</p>
        <div class="rel-acoes">
            <a href="#" class="btn-al btn-al-primary btn-sm" onclick="this.closest('.rel-card').querySelector('details.rel-op').open=true;this.closest('.rel-card').querySelector('details.rel-op').scrollIntoView({block:'nearest',behavior:'smooth'});return false;">
                <i class="fa-solid fa-print"></i> Gerar folha
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                As colunas <em>Est./Fed.</em> e <em>Resultado e observações</em> ficam em branco para preenchimento
                à mão. O campo de observações vem pautado com 2 linhas por eleitor: cabem 13 eleitores por folha,
                então um fiscal lotado (25) sai em 2 folhas. Data e responsável são preenchidos uma vez no rodapé.
                Layout em A4 paisagem, com a identidade visual da campanha.
                            <?= _exemplo('folha-pesquisa', 'A folha impressa, pronta para preencher') ?>
            </div>
        </details>
        <details class="al-abre rel-op"><summary>Opções da folha</summary>
        <div class="al-abre-corpo">
            <form method="get" action="<?= BASE_URL ?>/relatorios/pesquisa" target="_blank" class="al-form-row" style="align-items:end;">
                <input type="hidden" name="modo" value="impressao">
                <div class="al-form-group">
                    <label>Coordenador</label>
                    <select name="delegado_id" class="al-select" id="folha-delegado">
                        <option value="">Todos os coordenadores</option>
                        <?php foreach ($delegados as $d): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= Controller::e($d['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="al-form-group">
                    <label>Fiscal</label>
                    <select name="lideranca_id" class="al-select" id="folha-fiscal">
                        <option value="">Todos os fiscais (uma folha por fiscal)</option>
                        <?php foreach ($liderancas as $l): ?>
                            <option value="<?= (int)$l['id'] ?>" data-delegado="<?= (int)($l['delegado_id'] ?? 0) ?>">
                                <?= Controller::e($l['nome']) ?>
                                (<?= (int)$l['qtd_eleitores'] ?> eleitor<?= (int)$l['qtd_eleitores'] === 1 ? '' : 'es' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="small text-mute" id="folha-fiscal-hint">Selecione o coordenador para filtrar</span>
                </div>
                <div class="al-form-group">
                    <label>Zona</label>
                    <select name="zona" class="al-select">
                        <option value="">Todas</option>
                        <?php foreach ($zonas as $z): ?>
                            <option value="<?= Controller::e($z['numero']) ?>"><?= Controller::e($z['numero']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="al-form-group">
                    <label>Seção</label>
                    <select name="secao" class="al-select">
                        <option value="">Todas</option>
                        <?php
                        $secoesUnicasFolha = [];
                        foreach ($secoes as $s) { $secoesUnicasFolha[$s['secao']] = true; }
                        foreach (array_keys($secoesUnicasFolha) as $sec): ?>
                            <option value="<?= Controller::e($sec) ?>"><?= Controller::e($sec) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="al-form-group">
                    <label>Linhas extras</label>
                    <select name="linhas_extras" class="al-select">
                        <option value="0">0</option><option value="3">3</option>
                        <option value="5">5</option><option value="10">10</option>
                    </select>
                </div>
                <div class="al-form-group">
                    <label>Por folha</label>
                    <select name="por_pagina" class="al-select">
                        <option value="6">6 (observação bem grande)</option>
                        <option value="12">12</option>
                        <option value="13" selected>13 (recomendado — 25 em 2 folhas)</option>
                        <option value="25">25 (tudo em 1 folha, observação pequena)</option>
                        <option value="30">30 (denso)</option>
                    </select>
                </div>
                <div class="al-form-group" style="flex:0 0 auto;">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn-al btn-al-primary">Gerar folha PDF</button>
                </div>
            </form>
        </div>
        </details>
    </div>
<?php endif; ?>
</div>

<?php /* ============ 2. ACOMPANHAR A EQUIPE ============ */ ?>
<?php if ($gestao || $comExcl): ?>
<div class="rel-secao"><h2>Acompanhar a equipe</h2><span></span></div>
<div class="rel-grade">

<?php if ($gestao): ?>
    <div class="al-card rel-card" data-busca="progresso fiscais meta andamento parado ritmo media grafico">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e7f0ff;color:#2563EB;"><i class="fa-solid fa-gauge-high"></i></div>
            <h3>Progresso dos fiscais</h3>
            <span class="al-selo-novo">novo</span>
        </div>
        <p class="rel-resumo">Quem está produzindo e quem parou: cadastros no período, média por dia, dias parado e meta.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/progresso" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-chart-line"></i> Acompanhar
            </a>
            <a href="<?= BASE_URL ?>/relatorios/progresso?periodo=7&situacao=parados" class="btn-al btn-al-outline btn-sm">
                <i class="fa-solid fa-triangle-exclamation"></i> Ver quem está parado
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Escolha o período (7, 15, 30 dias ou datas específicas) e veja, por fiscal, quantos cadastrou,
                o gráfico dia a dia, a média diária, há quantos dias está parado, quanto falta para a meta e em
                quantos dias ela seria batida no ritmo atual. A meta pode ser definida por fiscal ou para a equipe
                inteira de uma vez. Tem filtro por coordenador, planilha e impressão.
                            <?= _exemplo('progresso', 'O acompanhamento por fiscal') ?>
            </div>
        </details>
    </div>

    <div class="al-card rel-card" data-busca="desempenho ranking equipe melhores coordenadores taxa confirmacao">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#fff4e0;color:#c47f12;"><i class="fa-solid fa-ranking-star"></i></div>
            <h3>Desempenho da equipe</h3>
        </div>
        <p class="rel-resumo">O ranking acumulado: quem cadastrou mais, quantos confirmou e a taxa de confirmação.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/desempenho" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-trophy"></i> Ver ranking
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Lista <?= $sup ? 'coordenadores e ' : '' ?>fiscais em ordem de produção, com eleitores cadastrados,
                confirmados, taxa de confirmação, quantos saíram da base e a data do último cadastro.
                            <?= _exemplo('desempenho', 'O ranking da equipe') ?>
            </div>
        </details>
    </div>

    <div class="al-card rel-card" data-busca="ligacoes tentativas atendeu numero nao existe conversa">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e6f7ee;color:#157347;"><i class="fa-solid fa-headset"></i></div>
            <h3>Ligações</h3>
        </div>
        <p class="rel-resumo">Cadastrar não é o trabalho, falar com a pessoa é. Quantas tentativas viraram conversa.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/ligacoes" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-chart-column"></i> Ver ligações
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Mostra, por fiscal, quantas tentativas de contato foram feitas, quantas viraram conversa
                e quantos números não existem.
                            <?= _exemplo('ligacoes', 'O relatório de ligações') ?>
            </div>
        </details>
    </div>
<?php endif; ?>

<?php if ($comExcl): ?>
    <div class="al-card rel-card" data-busca="exclusoes saiu da base perda motivo nao atende outro candidato">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#fdecec;color:#C8102E;"><i class="fa-solid fa-user-slash"></i></div>
            <h3>Exclusões da base</h3>
        </div>
        <p class="rel-resumo">Quem saiu da base e por quê, com o percentual de perda de cada fiscal.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/exclusoes" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-chart-column"></i> Ver relatório
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Separa por motivo (número que não existe, não atende, declarou voto em outro candidato) e traz a
                lista nominal com autor, data e rodada. Nada é apagado: os cadastros continuam no sistema,
                apenas fora das listas de trabalho.
                            <?= _exemplo('exclusoes', 'Quem saiu da base e por quê') ?>
            </div>
        </details>
    </div>
<?php endif; ?>

<?php if ($gestao): ?>
    <div class="al-card rel-card" data-busca="comparativo pesquisas rodadas base viva perdeu">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e7f0ff;color:#0033A0;"><i class="fa-solid fa-layer-group"></i></div>
            <h3>Comparativo de pesquisas</h3>
        </div>
        <p class="rel-resumo">As rodadas lado a lado: o que cada uma cadastrou, o que continua valendo e o que se perdeu.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/pesquisas" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-chart-column"></i> Ver comparativo
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Mostra também em que rodada cada fiscal entrou na equipe e o que produziu em cada uma delas.
                            <?= _exemplo('comparativo', 'As rodadas lado a lado') ?>
            </div>
        </details>
    </div>

    <div class="al-card rel-card" data-busca="contatos dos fiscais agenda telefonica whatsapp ligar telefone">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e6f7ee;color:#25D366;"><i class="fa-solid fa-address-book"></i></div>
            <h3>Contatos dos fiscais</h3>
        </div>
        <p class="rel-resumo">A agenda telefônica da equipe, por coordenador, pronta para ligar ou abrir o WhatsApp.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/contatos-fiscais" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-list"></i> Ver lista completa
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Traz e-mail, bairro, cidade e quantos eleitores cada fiscal já cadastrou. Dá para ligar ou abrir o
                WhatsApp com um clique, imprimir e exportar em CSV. Também aponta telefones repetidos entre fiscais.
                            <?= _exemplo('contatos', 'A agenda telefônica da equipe') ?>
            </div>
        </details>
        <details class="al-abre"><summary>Filtrar e exportar</summary>
        <div class="al-abre-corpo">
            <form method="get" action="<?= BASE_URL ?>/relatorios/contatos-fiscais" class="al-form-row" style="align-items:end;">
                <?php if ($usuario['tipo'] !== 'coordenador'): ?>
                <div class="al-form-group">
                    <label>Coordenador</label>
                    <select name="delegado_id" class="al-select">
                        <option value="">Todos os coordenadores</option>
                        <?php foreach ($delegados as $d): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= Controller::e($d['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="al-form-group" style="flex:0 0 auto;">
                    <label>Formato</label>
                    <select name="formato" class="al-select">
                        <option value="">Ver na tela</option>
                        <option value="pdf">PDF (impressão)</option>
                        <option value="excel">Excel (.xls)</option>
                        <option value="csv">CSV</option>
                    </select>
                </div>
                <div class="al-form-group" style="flex:0 0 auto;">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn-al btn-al-primary">Gerar lista</button>
                </div>
            </form>
        </div>
        </details>
    </div>
<?php endif; ?>
</div>
<?php endif; ?>

<?php /* ============ 3. DADOS E DOCUMENTOS ============ */ ?>
<div class="rel-secao"><h2>Dados e documentos</h2><span></span></div>
<div class="rel-grade">

    <div class="al-card rel-card" data-busca="ficha completa cadastros todos os dados excel csv titulo cpf">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#f0eefe;color:#6f42c1;"><i class="fa-solid fa-id-card"></i></div>
            <h3>Ficha completa dos cadastros</h3>
        </div>
        <p class="rel-resumo">Todos os dados de todo mundo, sem corte, com filtro e download em Excel ou CSV.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/ficha-completa" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-table-list"></i> Abrir relatório
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Nome, os dois telefones, CPF, número do título, zona, seção, local de votação, endereço, bairro,
                região, status, quem cadastrou, em que rodada e, se saiu da base, quando, por quem e por quê.
                Filtra por coordenador, fiscal, região, bairro, zona ou seção e baixa exatamente o que está na tela.
                            <?= _exemplo('ficha-completa', 'A ficha com todos os campos') ?>
            </div>
        </details>
    </div>

    <div class="al-card rel-card" data-busca="fora de maceio zona secao outro municipio satuba tse">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#fdecec;color:#C8102E;"><i class="fa-solid fa-location-dot"></i></div>
            <h3>Eleitores fora de Maceió</h3>
        </div>
        <p class="rel-resumo">Quem tem título de outro município e não vota na eleição municipal, separado por fiscal.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/fora-maceio" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-map-location-dot"></i> Ver relatório
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Puxa os eleitores cuja zona/seção do título pertence a outro município (Satuba, Messias, Rio Largo,
                Pilar...). Essa gente só vota na estadual e federal. Mostra a quem cada fiscal está vinculado,
                o percentual de perda de cada um e um bloco à parte com as zona/seção que não existem na base do TSE.
                            <?= _exemplo('fora-maceio', 'Os eleitores de outro município') ?>
            </div>
        </details>
        <details class="al-abre"><summary>Filtrar por equipe</summary>
        <div class="al-abre-corpo">
            <form method="get" action="<?= BASE_URL ?>/relatorios/fora-maceio" class="al-form-row" style="align-items:end;">
                <?php if ($sup): ?>
                <div class="al-form-group">
                    <label>Coordenador</label>
                    <select name="delegado_id" class="al-select">
                        <option value="">Todos os coordenadores</option>
                        <?php foreach ($delegados as $d): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= Controller::e($d['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="al-form-group">
                    <label>Fiscal</label>
                    <select name="lideranca_id" class="al-select">
                        <option value="">Todos os fiscais</option>
                        <?php foreach ($liderancas as $l): ?>
                            <option value="<?= (int)$l['id'] ?>">
                                <?= Controller::e($l['nome']) ?>
                                (<?= (int)$l['qtd_eleitores'] ?> eleitor<?= (int)$l['qtd_eleitores'] === 1 ? '' : 'es' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="al-form-group" style="flex:0 0 auto;">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn-al btn-al-primary">Gerar relatório</button>
                </div>
            </form>
        </div>
        </details>
    </div>

<?php if ($sup): ?>
    <div class="al-card rel-card" data-busca="mapa macrorregioes ra territorial bairro pdf">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e7f0ff;color:#2563EB;"><i class="fa-solid fa-map"></i></div>
            <h3>Relatório por mapa</h3>
        </div>
        <p class="rel-resumo">A visão territorial em PDF: resumo das macrorregiões e detalhamento por bairro.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/mapa" target="_blank" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-file-pdf"></i> Gerar panorama completo
            </a>
        </div>
        <details class="al-abre"><summary>Uma região específica</summary>
        <div class="al-abre-corpo">
            <form method="get" action="<?= BASE_URL ?>/relatorios/mapa" target="_blank" class="al-form-row" style="align-items:end;">
                <div class="al-form-group">
                    <label>Macrorregião</label>
                    <select name="ra_id" class="al-select">
                        <option value="">Todas as macrorregiões</option>
                        <?php foreach (($ras ?? []) as $ra): ?>
                            <option value="<?= (int)$ra['id'] ?>">
                                <?= Controller::e($ra['cod']) ?> &middot; <?= Controller::e($ra['nome']) ?>
                                (<?= (int)$ra['cadastros'] ?> cad.)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="al-form-group" style="flex:0 0 auto;">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn-al btn-al-primary">Gerar relatório</button>
                </div>
            </form>
        </div>
        </details>
    </div>
<?php endif; ?>

    <div class="al-card rel-card" data-busca="relatorio estrategico pdf apresentacao capa graficos documento oficial">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#fdecec;color:#d9433a;"><i class="fa-solid fa-file-pdf"></i></div>
            <h3>Relatório estratégico em PDF</h3>
        </div>
        <p class="rel-resumo">Documento pronto para apresentação: capa, sumário executivo, gráficos e tabelas.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/imprimir" target="_blank" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-print"></i> Gerar PDF
            </a>
            <a href="<?= BASE_URL ?>/relatorios/imprimir#noprint" target="_blank" class="btn-al btn-al-outline btn-sm">
                <i class="fa-solid fa-eye"></i> Pré-visualizar
            </a>
        </div>
        <details class="al-abre"><summary>Como funciona</summary>
            <div class="al-abre-corpo small text-mute">
                Segue a identidade visual de Maceió. O arquivo é gerado pelo próprio navegador: escolha
                "Salvar como PDF" na caixa de impressão.
                            <?= _exemplo('mapa', 'O relatório territorial em PDF') ?>
                            <?= _exemplo('estrategico', 'O documento de apresentação') ?>
            </div>
        </details>
    </div>

    <div class="al-card rel-card" data-busca="exportar csv excel planilha filtros bairro zona status">
        <div class="rel-topo">
            <div class="rel-ic" style="background:#e6f7ee;color:#1e9e57;"><i class="fa-solid fa-file-csv"></i></div>
            <h3>Exportar eleitores em planilha</h3>
        </div>
        <p class="rel-resumo">Planilhas filtradas por bairro, região, zona, status ou fiscal, prontas para o Excel.</p>
        <div class="rel-acoes">
            <a href="<?= BASE_URL ?>/relatorios/csv" class="btn-al btn-al-primary btn-sm">
                <i class="fa-solid fa-download"></i> Baixar base completa
            </a>
        </div>
        <details class="al-abre"><summary>Escolher filtros</summary>
        <div class="al-abre-corpo">
            <form method="get" action="<?= BASE_URL ?>/relatorios/csv" id="formExport">
                <div class="al-form-row">
                    <div class="al-form-group">
                        <label>Nome contendo</label>
                        <input type="text" name="nome" class="al-input">
                    </div>
                    <div class="al-form-group">
                        <label>Cidade</label>
                        <select name="cidade" class="al-select">
                            <option value="">Todas</option>
                            <option value="Maceio">Maceió</option>
                            <option value="Arapiraca">Arapiraca</option>
                            <option value="Palmeira dos Indios">Palmeira dos Índios</option>
                        </select>
                    </div>
                    <div class="al-form-group">
                        <label>Bairro</label>
                        <select name="bairro" class="al-select">
                            <option value="">Todos</option>
                            <?php foreach ($bairros as $b): ?>
                                <option value="<?= Controller::e($b['nome']) ?>">
                                    <?= Controller::e($b['nome']) ?> (<?= Controller::e($b['cidade']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="al-form-group">
                        <label>Região</label>
                        <select name="regiao_id" class="al-select">
                            <option value="">Todas</option>
                            <?php foreach ($regioes as $r): ?>
                                <option value="<?= (int)$r['id'] ?>"><?= Controller::e($r['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="al-form-group">
                        <label>Zona eleitoral</label>
                        <select name="zona" class="al-select">
                            <option value="">Todas</option>
                            <?php foreach ($zonas as $z): ?>
                                <option value="<?= Controller::e($z['numero']) ?>">
                                    <?= Controller::e($z['numero']) ?> - <?= Controller::e($z['cidade']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="al-form-group">
                        <label>Seção</label>
                        <select name="secao" class="al-select">
                            <option value="">Todas</option>
                            <?php
                            $secoesUnicasCsv = [];
                            foreach ($secoes as $s) { $secoesUnicasCsv[$s['secao']] = true; }
                            foreach (array_keys($secoesUnicasCsv) as $sec): ?>
                                <option value="<?= Controller::e($sec) ?>"><?= Controller::e($sec) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($sup): ?>
                    <div class="al-form-group">
                        <label>Coordenador</label>
                        <select name="delegado_id" class="al-select">
                            <option value="">Todos</option>
                            <?php foreach ($delegados as $d): ?>
                                <option value="<?= (int)$d['id'] ?>"><?= Controller::e($d['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="al-form-group">
                        <label>Fiscal</label>
                        <select name="lideranca_id" class="al-select">
                            <option value="">Todos</option>
                            <?php foreach ($liderancas as $l): ?>
                                <option value="<?= (int)$l['id'] ?>"><?= Controller::e($l['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="al-form-group">
                        <label>Status</label>
                        <select name="status" class="al-select">
                            <option value="">Todos</option>
                            <option value="confirmado">Confirmado</option>
                            <option value="indeciso">Indeciso</option>
                            <option value="nao_apto">Não apto</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-1" style="flex-wrap:wrap;">
                    <button type="submit" class="btn-al btn-al-primary">Baixar CSV</button>
                    <button type="button" class="btn-al btn-al-outline" onclick="gerarPdfFiltrado()">PDF com estes filtros</button>
                </div>
            </form>
        </div>
        </details>
    </div>
</div>

<script>
/* PDF usando os mesmos filtros da planilha */
function gerarPdfFiltrado() {
    var f = document.getElementById('formExport');
    var qs = new URLSearchParams(new FormData(f)).toString();
    window.open('<?= BASE_URL ?>/relatorios/imprimir' + (qs ? '?' + qs : ''), '_blank');
}

/* Busca instantanea: filtra os cards pelo titulo e pelas palavras-chave
   do data-busca. Sem recarregar nada, como manda o padrao da casa. */
(function () {
    var campo = document.getElementById('relBusca');
    if (!campo) return;
    var cards   = Array.prototype.slice.call(document.querySelectorAll('.rel-card'));
    var secoes  = Array.prototype.slice.call(document.querySelectorAll('.rel-secao'));
    var grades  = Array.prototype.slice.call(document.querySelectorAll('.rel-grade'));
    var vazio   = document.getElementById('relVazio');
    var semAcento = function (s) {
        return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    };
    var timer;
    function filtrar() {
        var t = semAcento(campo.value.trim());
        var achou = 0;
        cards.forEach(function (c) {
            var texto = semAcento((c.getAttribute('data-busca') || '') + ' ' + c.textContent);
            var ok = !t || texto.indexOf(t) !== -1;
            c.hidden = !ok;
            if (ok) achou++;
        });
        /* esconde a secao (e a grade) que ficou sem nenhum card visivel */
        grades.forEach(function (g, i) {
            var visiveis = g.querySelectorAll('.rel-card:not([hidden])').length;
            g.hidden = visiveis === 0;
            if (secoes[i]) secoes[i].hidden = visiveis === 0;
        });
        if (vazio) vazio.style.display = achou === 0 ? 'block' : 'none';
    }
    campo.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(filtrar, 120);   /* debounce curto */
    });
    /* Esc limpa a busca */
    campo.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { campo.value = ''; filtrar(); }
    });
    /* "/" em qualquer lugar da pagina foca a busca */
    document.addEventListener('keydown', function (e) {
        if (e.key === '/' && document.activeElement !== campo &&
            !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
            e.preventDefault(); campo.focus();
        }
    });
})();

/* Folha de pesquisa: ao escolher o coordenador, so ficam os fiscais dele.
   Sem JS o filtro do servidor continua resolvendo. */
(function () {
    var selDel = document.getElementById('folha-delegado');
    var selFis = document.getElementById('folha-fiscal');
    if (!selDel || !selFis) return;
    var hint  = document.getElementById('folha-fiscal-hint');
    var todas = Array.prototype.slice.call(selFis.options);
    function aplicar() {
        var del = selDel.value, visiveis = 0;
        selFis.innerHTML = '';
        todas.forEach(function (opt) {
            if (opt.value === '' || !del || opt.getAttribute('data-delegado') === del) {
                selFis.appendChild(opt);
                if (opt.value !== '') visiveis++;
            }
        });
        if (hint) {
            hint.textContent = del
                ? visiveis + ' fiscal' + (visiveis === 1 ? '' : 'is') + ' deste coordenador'
                : 'Selecione o coordenador para filtrar';
        }
        selFis.value = '';
    }
    selDel.addEventListener('change', aplicar);
    aplicar();
})();
</script>
