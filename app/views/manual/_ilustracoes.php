<!-- Desenvolvido por @alequizao - WhatsApp 5582988717072 -->
<?php
/**
 * app/views/manual/_ilustracoes.php
 * ---------------------------------------------------------------------------
 * Desenhos do manual, em SVG escrito a mao.
 *
 * Por que SVG inline e nao imagem: o sistema e usado no celular do fiscal, as
 * vezes com internet ruim, e o manual precisa imprimir bem em preto e branco.
 * SVG nao pesa, nao depende de arquivo externo, acompanha o zoom do texto e
 * sai nitido na impressora. Cada desenho tambem carrega <title> para quem usa
 * leitor de tela.
 *
 * Uso:  ilustracao('fluxo_exclusao');
 */
function ilustracao(string $qual): void
{
    $A = '#0033A0';   // azul institucional
    $V = '#C8102E';   // vermelho (saida / bloqueio)
    $G = '#157347';   // verde (base viva)
    $C = '#64748B';   // texto secundario
    $L = '#E6EAF0';   // linhas

    switch ($qual):

    // =====================================================================
    case 'fluxo_exclusao': ?>
    <figure class="man-fig">
      <svg viewBox="0 0 720 250" role="img" aria-labelledby="t-fx" class="man-svg">
        <title id="t-fx">O que acontece quando um eleitor é excluído</title>
        <defs>
          <marker id="seta" markerWidth="9" markerHeight="9" refX="8" refY="4.5" orient="auto">
            <path d="M0,0 L9,4.5 L0,9 z" fill="<?= $C ?>"/>
          </marker>
        </defs>

        <!-- Base viva -->
        <rect x="10" y="90" width="130" height="62" rx="10" fill="#fff" stroke="<?= $G ?>" stroke-width="2"/>
        <text x="75" y="115" text-anchor="middle" font-size="14" font-weight="700" fill="<?= $G ?>">Base viva</text>
        <text x="75" y="134" text-anchor="middle" font-size="11" fill="<?= $C ?>">lista do fiscal</text>

        <line x1="145" y1="121" x2="195" y2="121" stroke="<?= $C ?>" stroke-width="2" marker-end="url(#seta)"/>
        <text x="170" y="112" text-anchor="middle" font-size="10" fill="<?= $C ?>">excluir</text>

        <!-- Escolha do motivo -->
        <rect x="200" y="78" width="150" height="86" rx="10" fill="#FFF8E6" stroke="#D9A400" stroke-width="2"/>
        <text x="275" y="104" text-anchor="middle" font-size="13" font-weight="700" fill="#8A6A00">Escolher o motivo</text>
        <text x="275" y="124" text-anchor="middle" font-size="11" fill="<?= $C ?>">obrigatório</text>
        <text x="275" y="142" text-anchor="middle" font-size="11" fill="<?= $C ?>">+ observação</text>

        <!-- Ramo reversivel -->
        <path d="M355,100 L410,52" stroke="<?= $C ?>" stroke-width="2" fill="none" marker-end="url(#seta)"/>
        <text x="368" y="66" font-size="10" fill="<?= $C ?>">reversível</text>
        <rect x="418" y="18" width="180" height="66" rx="10" fill="#fff" stroke="<?= $A ?>" stroke-width="2"/>
        <text x="508" y="42" text-anchor="middle" font-size="13" font-weight="700" fill="<?= $A ?>">Excluídos</text>
        <text x="508" y="60" text-anchor="middle" font-size="10.5" fill="<?= $C ?>">não atende · nº não existe</text>
        <text x="508" y="75" text-anchor="middle" font-size="10.5" fill="<?= $C ?>">dados errados · mudou</text>

        <!-- Ramo definitivo -->
        <path d="M355,142 L410,192" stroke="<?= $V ?>" stroke-width="2" fill="none" marker-end="url(#seta)"/>
        <text x="360" y="182" font-size="10" fill="<?= $V ?>">definitivo</text>
        <rect x="418" y="160" width="180" height="66" rx="10" fill="#FDECEE" stroke="<?= $V ?>" stroke-width="2"/>
        <text x="508" y="184" text-anchor="middle" font-size="13" font-weight="700" fill="<?= $V ?>">Excluídos + BLOQUEIO</text>
        <text x="508" y="201" text-anchor="middle" font-size="10.5" fill="<?= $C ?>">vota em outro · pediu p/ sair</text>
        <text x="508" y="216" text-anchor="middle" font-size="10.5" fill="<?= $C ?>">falecido · duplicado</text>

        <!-- Volta -->
        <path d="M608,51 C670,51 670,121 145,121" stroke="<?= $A ?>" stroke-width="2"
              fill="none" stroke-dasharray="5 4" marker-end="url(#seta)"/>
        <text x="640" y="90" text-anchor="middle" font-size="10" fill="<?= $A ?>">supervisão</text>
        <text x="640" y="103" text-anchor="middle" font-size="10" fill="<?= $A ?>">pode reativar</text>

        <!-- Barrado -->
        <path d="M608,193 C660,193 660,240 300,240" stroke="<?= $V ?>" stroke-width="2"
              fill="none" stroke-dasharray="5 4"/>
        <text x="300" y="238" text-anchor="end" font-size="10" font-weight="700" fill="<?= $V ?>">
          não pode ser recadastrado por ninguém
        </text>
      </svg>
      <figcaption>
        Excluir nunca apaga. O registro sai da lista de trabalho e vai para
        <strong>Excluídos</strong>. Se o motivo for definitivo, a pessoa também entra na
        <strong>lista de bloqueio</strong> e nenhum fiscal consegue cadastrá-la de novo.
      </figcaption>
    </figure>
    <?php break;

    // =====================================================================
    case 'hierarquia': ?>
    <figure class="man-fig">
      <svg viewBox="0 0 620 230" role="img" aria-labelledby="t-hi" class="man-svg">
        <title id="t-hi">Hierarquia: quem enxerga quem</title>

        <rect x="230" y="10" width="160" height="46" rx="10" fill="<?= $A ?>"/>
        <text x="310" y="32" text-anchor="middle" font-size="13" font-weight="700" fill="#fff">Supervisão</text>
        <text x="310" y="48" text-anchor="middle" font-size="10" fill="#D6E2FA">enxerga tudo</text>

        <line x1="310" y1="56" x2="310" y2="80" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="150" y1="80" x2="470" y2="80" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="150" y1="80" x2="150" y2="96" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="470" y1="80" x2="470" y2="96" stroke="<?= $L ?>" stroke-width="2"/>

        <rect x="80" y="96" width="140" height="44" rx="9" fill="#fff" stroke="<?= $A ?>" stroke-width="2"/>
        <text x="150" y="116" text-anchor="middle" font-size="12" font-weight="700" fill="<?= $A ?>">Coordenador A</text>
        <text x="150" y="132" text-anchor="middle" font-size="9.5" fill="<?= $C ?>">só a equipe dele</text>

        <rect x="400" y="96" width="140" height="44" rx="9" fill="#fff" stroke="<?= $A ?>" stroke-width="2"/>
        <text x="470" y="116" text-anchor="middle" font-size="12" font-weight="700" fill="<?= $A ?>">Coordenador B</text>
        <text x="470" y="132" text-anchor="middle" font-size="9.5" fill="<?= $C ?>">só a equipe dele</text>

        <line x1="150" y1="140" x2="150" y2="156" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="90"  y1="156" x2="210" y2="156" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="90"  y1="156" x2="90"  y2="172" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="210" y1="156" x2="210" y2="172" stroke="<?= $L ?>" stroke-width="2"/>
        <line x1="470" y1="140" x2="470" y2="172" stroke="<?= $L ?>" stroke-width="2"/>

        <rect x="35"  y="172" width="110" height="42" rx="9" fill="#F1F5F9" stroke="<?= $L ?>"/>
        <text x="90" y="190" text-anchor="middle" font-size="11.5" font-weight="700">Fiscal</text>
        <text x="90" y="205" text-anchor="middle" font-size="9.5" fill="<?= $C ?>">só os dele</text>

        <rect x="155" y="172" width="110" height="42" rx="9" fill="#F1F5F9" stroke="<?= $L ?>"/>
        <text x="210" y="190" text-anchor="middle" font-size="11.5" font-weight="700">Fiscal</text>
        <text x="210" y="205" text-anchor="middle" font-size="9.5" fill="<?= $C ?>">só os dele</text>

        <rect x="415" y="172" width="110" height="42" rx="9" fill="#F1F5F9" stroke="<?= $L ?>"/>
        <text x="470" y="190" text-anchor="middle" font-size="11.5" font-weight="700">Fiscal</text>
        <text x="470" y="205" text-anchor="middle" font-size="9.5" fill="<?= $C ?>">só os dele</text>
      </svg>
      <figcaption>
        Cada pessoa só enxerga o que está abaixo dela. Um fiscal nunca vê os eleitores
        de outro fiscal, e um coordenador nunca vê a equipe do outro coordenador.
      </figcaption>
    </figure>
    <?php break;

    // =====================================================================
    case 'rodadas': ?>
    <figure class="man-fig">
      <svg viewBox="0 0 700 170" role="img" aria-labelledby="t-ro" class="man-svg">
        <title id="t-ro">Como as rodadas de pesquisa classificam os cadastros</title>
        <defs>
          <marker id="seta2" markerWidth="9" markerHeight="9" refX="8" refY="4.5" orient="auto">
            <path d="M0,0 L9,4.5 L0,9 z" fill="<?= $C ?>"/>
          </marker>
        </defs>

        <line x1="30" y1="60" x2="670" y2="60" stroke="<?= $L ?>" stroke-width="3"/>

        <?php
        $etapas = [
            [ 90, '1ª', 'Montagem da base', 'encerrada', $C],
            [310, '2ª', 'Ligações e correção', 'EM ANDAMENTO', $G],
            [530, '3ª', 'Próxima etapa', 'ainda não aberta', $L],
        ];
        foreach ($etapas as [$x, $num, $rot, $situacao, $cor]): ?>
          <circle cx="<?= $x ?>" cy="60" r="20" fill="<?= $situacao === 'EM ANDAMENTO' ? $G : '#fff' ?>"
                  stroke="<?= $situacao === 'ainda não aberta' ? $L : $cor ?>" stroke-width="3"/>
          <text x="<?= $x ?>" y="66" text-anchor="middle" font-size="14" font-weight="700"
                fill="<?= $situacao === 'EM ANDAMENTO' ? '#fff' : $cor ?>"><?= $num ?></text>
          <text x="<?= $x ?>" y="102" text-anchor="middle" font-size="12" font-weight="700"><?= $rot ?></text>
          <text x="<?= $x ?>" y="118" text-anchor="middle" font-size="10" fill="<?= $cor ?>"><?= $situacao ?></text>
        <?php endforeach; ?>

        <rect x="30" y="130" width="240" height="30" rx="8" fill="#F1F5F9"/>
        <text x="150" y="149" text-anchor="middle" font-size="11" fill="<?= $C ?>">
          quem entrou aqui fica <tspan font-weight="700">1ª</tspan> para sempre
        </text>

        <rect x="250" y="10" width="240" height="30" rx="8" fill="#ECFAF1"/>
        <text x="370" y="29" text-anchor="middle" font-size="11" fill="<?= $G ?>">
          todo cadastro novo entra como <tspan font-weight="700">2ª</tspan>
        </text>

        <line x1="600" y1="60" x2="660" y2="60" stroke="<?= $C ?>" stroke-width="2" marker-end="url(#seta2)"/>
      </svg>
      <figcaption>
        A rodada <strong>em andamento</strong> carimba automaticamente cada cadastro novo.
        Ao virar a etapa, os cadastros antigos <strong>não</strong> mudam de rodada — é isso
        que permite comparar uma pesquisa com a outra depois.
      </figcaption>
    </figure>
    <?php break;

    // =====================================================================
    case 'cartao_ligacao': ?>
    <figure class="man-fig">
      <svg viewBox="0 0 560 260" role="img" aria-labelledby="t-ca" class="man-svg">
        <title id="t-ca">Anatomia do cartão de ligação no painel de pesquisa</title>

        <rect x="20" y="20" width="330" height="220" rx="14" fill="#fff" stroke="<?= $L ?>" stroke-width="2"/>
        <rect x="20" y="20" width="5" height="220" rx="3" fill="<?= $G ?>"/>

        <text x="44" y="48" font-size="14" font-weight="700">Maria da Silva</text>
        <text x="44" y="66" font-size="10.5" fill="<?= $C ?>">Zona 3 · Seção 118 · Benedito Bentes</text>
        <text x="332" y="46" text-anchor="end" font-size="10.5" font-weight="700" fill="<?= $G ?>">✓ Atendeu</text>

        <rect x="44" y="80" width="120" height="30" rx="9" fill="#007AFF"/>
        <text x="104" y="100" text-anchor="middle" font-size="11.5" font-weight="700" fill="#fff">(82) 99999-0000</text>
        <rect x="172" y="80" width="46" height="30" rx="9" fill="#34C759"/>
        <text x="195" y="100" text-anchor="middle" font-size="11" fill="#fff">Zap</text>

        <text x="44" y="132" font-size="9" font-weight="700" fill="<?= $C ?>">APTO PARA</text>
        <rect x="44" y="138" width="74" height="26" rx="13" fill="#007AFF"/>
        <text x="81" y="155" text-anchor="middle" font-size="11" fill="#fff">Estadual</text>
        <rect x="124" y="138" width="66" height="26" rx="13" fill="#fff" stroke="<?= $L ?>"/>
        <text x="157" y="155" text-anchor="middle" font-size="11" fill="<?= $C ?>">Federal</text>

        <text x="44" y="186" font-size="9" font-weight="700" fill="<?= $C ?>">RESULTADO DA LIGAÇÃO</text>
        <rect x="44" y="192" width="76" height="26" rx="13" fill="#34C759"/>
        <text x="82" y="209" text-anchor="middle" font-size="11" fill="#fff">✓ Atendeu</text>
        <rect x="126" y="192" width="94" height="26" rx="13" fill="#fff" stroke="<?= $L ?>"/>
        <text x="173" y="209" text-anchor="middle" font-size="11" fill="<?= $C ?>">Não atendeu</text>
        <rect x="226" y="192" width="106" height="26" rx="13" fill="#fff" stroke="<?= $L ?>"/>
        <text x="279" y="209" text-anchor="middle" font-size="11" fill="<?= $C ?>">Nº não existe</text>

        <!-- chamadas -->
        <line x1="352" y1="42"  x2="400" y2="42"  stroke="<?= $A ?>" stroke-width="1.5"/>
        <text x="406" y="46" font-size="10.5" fill="<?= $A ?>">o que ficou da última ligação</text>

        <line x1="222" y1="95"  x2="400" y2="95"  stroke="<?= $A ?>" stroke-width="1.5"/>
        <text x="406" y="99" font-size="10.5" fill="<?= $A ?>">toque e o telefone já disca</text>

        <line x1="352" y1="151" x2="400" y2="151" stroke="<?= $A ?>" stroke-width="1.5"/>
        <text x="406" y="146" font-size="10.5" fill="<?= $A ?>">marca no cadastro,</text>
        <text x="406" y="159" font-size="10.5" fill="<?= $A ?>">salva na hora</text>

        <line x1="340" y1="205" x2="400" y2="205" stroke="<?= $A ?>" stroke-width="1.5"/>
        <text x="406" y="200" font-size="10.5" fill="<?= $A ?>">um toque grava a ligação</text>
        <text x="406" y="213" font-size="10.5" fill="<?= $A ?>">no relatório</text>
      </svg>
      <figcaption>
        No <strong>Painel de pesquisa</strong> cada eleitor é um cartão. Tudo o que você
        toca é gravado no sistema na hora — sem internet, fica guardado e sobe sozinho.
      </figcaption>
    </figure>
    <?php break;

    // =====================================================================
    case 'limite_25': ?>
    <figure class="man-fig">
      <svg viewBox="0 0 620 150" role="img" aria-labelledby="t-li" class="man-svg">
        <title id="t-li">Eleitor excluído não ocupa vaga no limite do fiscal</title>

        <text x="20" y="28" font-size="12" font-weight="700" fill="<?= $C ?>">ANTES DE EXCLUIR</text>
        <?php for ($i = 0; $i < 25; $i++):
              $x = 20 + ($i % 13) * 21; $y = 40 + intdiv($i, 13) * 24; ?>
          <rect x="<?= $x ?>" y="<?= $y ?>" width="17" height="18" rx="4"
                fill="<?= $i >= 22 ? '#FDECEE' : '#ECFAF1' ?>"
                stroke="<?= $i >= 22 ? $V : $G ?>" stroke-width="1.5"/>
        <?php endfor; ?>
        <text x="300" y="54" font-size="11.5" fill="<?= $V ?>" font-weight="700">25/25 — lista cheia</text>
        <text x="300" y="70" font-size="10.5" fill="<?= $C ?>">3 números não existem, mas ocupam vaga</text>

        <line x1="20" y1="96" x2="600" y2="96" stroke="<?= $L ?>" stroke-width="1.5" stroke-dasharray="4 4"/>

        <text x="20" y="118" font-size="12" font-weight="700" fill="<?= $C ?>">DEPOIS DE EXCLUIR</text>
        <?php for ($i = 0; $i < 25; $i++):
              $x = 20 + ($i % 13) * 21; $y = 126 + intdiv($i, 13) * 24; ?>
          <rect x="<?= $x ?>" y="<?= $y ?>" width="17" height="18" rx="4"
                fill="<?= $i >= 22 ? '#fff' : '#ECFAF1' ?>"
                stroke="<?= $i >= 22 ? $L : $G ?>" stroke-width="1.5"
                stroke-dasharray="<?= $i >= 22 ? '3 2' : '0' ?>"/>
        <?php endfor; ?>
        <text x="300" y="140" font-size="11.5" fill="<?= $G ?>" font-weight="700">22/25 — 3 vagas livres</text>
      </svg>
      <figcaption>
        O eleitor excluído continua no sistema, mas <strong>deixa de ocupar vaga</strong>.
        O fiscal volta a poder cadastrar sem precisar apagar ninguém.
      </figcaption>
    </figure>
    <?php break;

    endswitch;
}
