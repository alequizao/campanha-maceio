<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * config/config.php
 * --------------------------------------------------------------
 * Constantes globais do sistema.
 * --------------------------------------------------------------
 */

define('APP_NAME',     'Pesquisa');
define("APP_VERSION",  "2.6.1");

/**
 * Maximo de eleitores que cada fiscal pode ter na LISTA ATIVA.
 * Eleitor excluido (ativo = 0) NAO ocupa vaga: ele sai da lista de trabalho,
 * continua no sistema como historico e libera o espaco para o fiscal
 * trabalhar. Aplicado em app/models/Eleitor.php (criacao e troca de fiscal).
 */
define('LIMITE_ELEITORES_LIDERANCA', 25);

/**
 * MOTIVOS DE SAIDA DE UM ELEITOR
 * ------------------------------------------------------------------
 * Cada motivo diz o que o sistema faz depois da exclusao:
 *   'definitivo' => true  : entra na LISTA DE BLOQUEIO. A pessoa nao pode
 *                           ser recadastrada por nenhum fiscal, em nenhuma
 *                           rodada. Ex.: declarou voto em outro candidato,
 *                           pediu para sair, falecimento.
 *   'definitivo' => false : sai da lista de trabalho mas pode voltar numa
 *                           proxima rodada, se a supervisao reativar.
 * Em todos os casos o registro CONTINUA no sistema, visivel em Excluidos.
 */
function motivos_saida(): array
{
    return [
        'nao_atende'         => ['rotulo' => 'Nao atende',                      'definitivo' => false, 'ajuda' => 'Ligou varias vezes e a pessoa nunca atendeu.'],
        'numero_nao_existe'  => ['rotulo' => 'Numero nao existe',               'definitivo' => false, 'ajuda' => 'A operadora informa que o numero nao esta em uso.'],
        'numero_errado'      => ['rotulo' => 'Numero errado / de outra pessoa', 'definitivo' => false, 'ajuda' => 'Atendeu outra pessoa; o contato do eleitor esta errado.'],
        'sem_telefone'       => ['rotulo' => 'Cadastrado sem telefone',         'definitivo' => false, 'ajuda' => 'Registro entrou sem contato valido.'],
        'dados_errados'      => ['rotulo' => 'Dados errados',                   'definitivo' => false, 'ajuda' => 'Titulo, zona ou secao incorretos e sem como corrigir.'],
        'mudou_de_cidade'    => ['rotulo' => 'Mudou de cidade',                 'definitivo' => false, 'ajuda' => 'Nao vota mais em Maceio.'],
        'nao_e_da_campanha'  => ['rotulo' => 'Vota em outro candidato',         'definitivo' => true,  'ajuda' => 'Declarou apoio a outro candidato. Nao pode voltar para a base.'],
        'pediu_para_sair'    => ['rotulo' => 'Pediu para sair da lista',        'definitivo' => true,  'ajuda' => 'A propria pessoa pediu para nao ser mais contatada (LGPD).'],
        'falecido'           => ['rotulo' => 'Falecido',                        'definitivo' => true,  'ajuda' => 'Registro encerrado por falecimento.'],
        'duplicado'          => ['rotulo' => 'Cadastro duplicado',              'definitivo' => true,  'ajuda' => 'A mesma pessoa ja esta cadastrada em outro registro.'],
        'outro'              => ['rotulo' => 'Outro motivo',                    'definitivo' => false, 'ajuda' => 'Descreva no campo de observacao.'],
        // Usado apenas pela recuperacao dos registros apagados antes da v2.5.
        'removido_antes_do_sistema' => ['rotulo' => 'Removido antes do historico', 'definitivo' => false, 'ajuda' => 'Recuperado dos backups: foi apagado quando o sistema ainda nao guardava o motivo.'],
    ];
}

/** Rotulo amigavel de um motivo de saida. */
function rotulo_motivo(?string $motivo): string
{
    $m = motivos_saida();
    return $m[$motivo]['rotulo'] ?? ($motivo ? ucfirst(str_replace('_', ' ', $motivo)) : '-');
}

/** O motivo bloqueia a pessoa para sempre? */
function motivo_e_definitivo(?string $motivo): bool
{
    return !empty(motivos_saida()[$motivo]['definitivo']);
}

/** Resultados possiveis de um contato (ligacao / WhatsApp / visita). */
function resultados_contato(): array
{
    return [
        'atendeu'            => 'Atendeu',
        'nao_atendeu'        => 'Nao atendeu',
        'numero_inexistente' => 'Numero inexistente',
        'numero_errado'      => 'Numero errado / outra pessoa',
        'caixa_postal'       => 'Recado / caixa postal',
        'recusou'            => 'Recusou falar',
        'remarcar'           => 'Pediu para ligar depois',
    ];
}

/**
 * CONFERENCIA DO TITULO NO SITE DO TSE.
 *
 * A equipe copia o numero do titulo da ficha completa, consulta no
 * autoatendimento do TSE e volta para marcar o que encontrou. Sem marcacao
 * (NULL) o cadastro conta como PENDENTE - e assim que a tela sabe o que
 * ainda falta consultar.
 *
 * 'problema' => true marca o que precisa de acao da equipe (o resultado
 * ruim da consulta), para o relatorio somar tudo num numero so.
 */
function situacoes_tse(): array
{
    return [
        'ok'              => ['rotulo' => 'Confere',              'cor' => '#157347', 'icone' => 'fa-circle-check',        'problema' => false, 'ajuda' => 'O titulo existe e os dados batem com o cadastro.'],
        'divergente'      => ['rotulo' => 'Dados divergentes',    'cor' => '#F0A202', 'icone' => 'fa-triangle-exclamation','problema' => true,  'ajuda' => 'O titulo existe, mas nome, zona ou secao estao diferentes do que temos.'],
        'nao_encontrado'  => ['rotulo' => 'Nao encontrado',       'cor' => '#C8102E', 'icone' => 'fa-circle-xmark',        'problema' => true,  'ajuda' => 'O TSE nao localizou esse numero de titulo.'],
        'irregular'       => ['rotulo' => 'Situacao irregular',   'cor' => '#C8102E', 'icone' => 'fa-ban',                 'problema' => true,  'ajuda' => 'Titulo cancelado, suspenso ou nao regular - a pessoa nao vota.'],
        'outro_municipio' => ['rotulo' => 'Vota em outra cidade', 'cor' => '#0033A0', 'icone' => 'fa-location-dot',        'problema' => true,  'ajuda' => 'O titulo e de outro municipio: nao vota na eleicao municipal de Maceio.'],
    ];
}

/**
 * BIOMETRIA - anotada A PARTE da situacao do titulo.
 *
 * Sao coisas independentes: da para o titulo estar regular e a pessoa nao ter
 * feito a coleta biometrica. Quem esta com biometria pendente precisa passar
 * na Justica Eleitoral - e uma lista de trabalho da campanha, nao um problema
 * do cadastro.
 */
function situacoes_biometria(): array
{
    return [
        'ok'    => ['rotulo' => 'Biometria feita',  'cor' => '#157347', 'icone' => 'fa-fingerprint'],
        'falta' => ['rotulo' => 'Falta biometria',  'cor' => '#8B5CF6', 'icone' => 'fa-fingerprint'],
    ];
}

/** Rotulo amigavel da biometria (vazio = ninguem informou ainda). */
function rotulo_biometria(?string $b): string
{
    if (!$b) return 'Não informado';
    return situacoes_biometria()[$b]['rotulo'] ?? $b;
}

/** Rotulo amigavel da conferencia no TSE (vazio = ainda nao conferido). */
function rotulo_tse(?string $situacao): string
{
    if (!$situacao) return 'Pendente';
    return situacoes_tse()[$situacao]['rotulo'] ?? $situacao;
}

/** A conferencia apontou problema que a equipe precisa resolver? */
function tse_e_problema(?string $situacao): bool
{
    return !empty(situacoes_tse()[$situacao]['problema']);
}

/**
 * Autoatendimento do TSE, JA na tela do servico que a equipe usa (o "id" e
 * a rota interna do proprio site do TSE - abrindo assim a pessoa cai direto
 * no campo de consulta, sem passar pelo menu).
 *
 * Se o TSE trocar esse 'id', o atalho e o script continuam funcionando: os
 * dois sabem CLICAR no cartao do servico sozinhos (por caminho exato e, se
 * o layout mudar, procurando pelo texto do cartao).
 *
 * O sistema AINDA anexa '&camp_titulo=<numero>' nesse endereco. O TSE ignora
 * o parametro, mas o atalho de preenchimento (bookmarklet da tela de ficha
 * completa) le o numero dali e digita no campo por nos. Nenhum site pode
 * escrever dentro de outro site - so um atalho rodando NA pagina do TSE.
 */
define('TSE_CONSULTA_URL', 'https://www.tse.jus.br/servicos-eleitorais/autoatendimento-eleitoral#/?id=1786540026708');

/** Campo do numero do titulo na tela do TSE (usado pelo atalho de preenchimento). */
define('TSE_CAMPO_TITULO', '#titulo-cpf-nome');

/** Codigo da UF de Alagoas dentro do numero do titulo de eleitor. */
define('TSE_UF_ALAGOAS', '17');

/**
 * PRE-CONFERENCIA AUTOMATICA DO NUMERO DO TITULO.
 *
 * O numero do titulo NAO e um numero qualquer: os 8 primeiros digitos sao o
 * sequencial, os 2 seguintes dizem o ESTADO e os 2 ultimos sao digitos
 * verificadores calculados a partir dos outros. Ou seja: da para saber, sem
 * consultar nada, que um numero foi digitado errado.
 *
 * E o que mais aparece na pratica - titulo lido errado da foto ou do papel.
 * Este teste separa esses casos antes de a equipe gastar consulta no TSE.
 *
 * Retorna ['valido'=>bool, 'uf'=>string, 'motivo'=>string].
 */
function checar_titulo_eleitoral(?string $numero): array
{
    $d = preg_replace('/\D+/', '', (string)$numero);

    if ($d === '')            return ['valido' => false, 'uf' => '', 'motivo' => 'Cadastro sem numero de titulo.'];
    if (strlen($d) < 5)       return ['valido' => false, 'uf' => '', 'motivo' => 'Numero de titulo incompleto.'];
    // O titulo tem 12 digitos; alguns estados usam 11 e o zero a esquerda se
    // perde quando o numero passa por planilha. Completamos antes de testar.
    $d = str_pad($d, 12, '0', STR_PAD_LEFT);
    if (strlen($d) > 12)      return ['valido' => false, 'uf' => '', 'motivo' => 'Numero de titulo com digitos demais.'];

    $seq = substr($d, 0, 8);
    $uf  = substr($d, 8, 2);
    $dv1 = (int)$d[10];
    $dv2 = (int)$d[11];

    if ((int)$uf < 1 || (int)$uf > 28) {
        return ['valido' => false, 'uf' => $uf, 'motivo' => 'Estado invalido dentro do numero do titulo.'];
    }

    // Digito 1: sequencial com pesos 2..9. Resto 0 vale 0 (1 em SP e MG),
    // resto 10 vale 0 - regra do proprio TSE.
    $soma = 0;
    for ($i = 0; $i < 8; $i++) $soma += (int)$seq[$i] * ($i + 2);
    $r = $soma % 11;
    $calc1 = ($r === 0) ? (in_array($uf, ['01','02'], true) ? 1 : 0) : (($r === 10) ? 0 : $r);

    // Digito 2: os dois digitos do estado + o primeiro verificador, pesos 7,8,9.
    $soma2 = (int)$uf[0] * 7 + (int)$uf[1] * 8 + $calc1 * 9;
    $r2 = $soma2 % 11;
    $calc2 = ($r2 === 0) ? (in_array($uf, ['01','02'], true) ? 1 : 0) : (($r2 === 10) ? 0 : $r2);

    if ($dv1 !== $calc1 || $dv2 !== $calc2) {
        return ['valido' => false, 'uf' => $uf, 'motivo' => 'Numero de titulo invalido (digito verificador nao confere) - provavel erro de digitacao.'];
    }
    if ($uf !== TSE_UF_ALAGOAS) {
        return ['valido' => true, 'uf' => $uf, 'motivo' => 'Titulo emitido em outro estado (nao e de Alagoas).'];
    }
    return ['valido' => true, 'uf' => $uf, 'motivo' => ''];
}

/** Somente estes perfis reativam um eleitor excluido. */
function pode_reativar($u): bool
{
    return eh_supervisao($u);
}

/**
 * O perfil 'master' (suporte/desenvolvedor) tem PODER TOTAL: enxerga e faz
 * tudo o que a supervisao faz - cadastrar, editar, remover, ver senha,
 * relatorios, indicacoes. Use este helper em vez de comparar o tipo com
 * 'supervisao' na mao, senao o master perde botao/tela sem ninguem notar.
 *
 * @param array|string|null $u Usuario logado (array) ou o tipo direto.
 */
function eh_supervisao($u): bool
{
    $tipo = is_array($u) ? ($u['tipo'] ?? '') : (string)$u;
    return $tipo === 'supervisao' || $tipo === 'master';
}

// Assinatura do desenvolvedor (rodape de todas as paginas).
// Render em app/views/layouts/assinatura.php
define('DEV_NOME',     '@alequizao');
define('DEV_WHATSAPP', '5582988717072');

// Permite que mais de um eleitor use o mesmo telefone.
// Motivo: e comum familias que moram na mesma casa compartilharem um unico
// numero (marido/esposa, mae/filho). Com false, volta a bloquear duplicidade.
// Quando true o sistema apenas AVISA que o numero ja existe, mas deixa salvar.
define('PERMITIR_TELEFONE_DUPLICADO', true);

// Caminhos
define('BASE_PATH',       dirname(__DIR__));
define('APP_PATH',        BASE_PATH . '/app');
define('CONTROLLER_PATH', APP_PATH  . '/controllers');
define('MODEL_PATH',      APP_PATH  . '/models');
define('VIEW_PATH',       APP_PATH  . '/views');
define('CONFIG_PATH',     BASE_PATH . '/config');
define('ROUTES_PATH',     BASE_PATH . '/routes');

// URL base - auto-detectada a partir da localizacao do index.php.
// Funciona em qualquer subpasta (ex: /, /projeto/, /projeto/public/) sem
// precisar editar nada. Pode ser sobrescrita definindo a constante
// BASE_URL antes de incluir este arquivo (ou via variavel de ambiente).
if (!defined('BASE_URL')) {
    $envBase = getenv('APP_BASE_URL');
    if ($envBase !== false) {
        define('BASE_URL', rtrim($envBase, '/'));
    } else {
        // SCRIPT_NAME aponta para o index.php que esta servindo a request
        // (ex: "/projeto-pesquisa-eleitoral/public/index.php" ou "/projeto/index.php").
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $scriptDir = rtrim($scriptDir, '/');
        // Se o front controller esta dentro de "public/" mas o usuario acessa
        // pela raiz do projeto (via rewrite), removemos o sufixo "/public" para
        // que os links gerados apontem para a URL "limpa".
        if (substr($scriptDir, -7) === '/public'
            && isset($_SERVER['REQUEST_URI'])
            && strpos($_SERVER['REQUEST_URI'], $scriptDir) !== 0) {
            $scriptDir = substr($scriptDir, 0, -7);
        }
        define('BASE_URL', $scriptDir);
    }
}

// Cores oficiais (Bandeira de Maceio)
define('COR_AZUL',     '#0033A0');
define('COR_VERMELHO', '#C8102E');
define('COR_BRANCO',   '#FFFFFF');

// Configuracao de sessao segura
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode',  1);
ini_set('session.cookie_httponly',  1);
ini_set('session.cookie_samesite',  'Strict');

// Cookie de sessao so trafega em HTTPS. Sem isto, um wi-fi publico consegue
// ler o cookie e entrar como a pessoa - risco real, porque o fiscal usa o
// sistema na rua. Ligado apenas quando a conexao E https, senao o login
// quebraria em acesso local por http (127.0.0.1) durante manutencao.
$ehHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if ($ehHttps) {
    ini_set('session.cookie_secure', 1);
}

/* ---------------------------------------------------------------
 * SESSAO QUE NAO CAI.
 *
 * O padrao do PHP derrubava todo mundo: gc_maxlifetime de 1440s (24
 * minutos parado = deslogado) e cookie de sessao que morria ao fechar o
 * navegador. Fiscal na rua abre e fecha o celular o tempo todo - e cada
 * queda dessas custa cadastro perdido.
 *
 * Alem do tempo, as sessoes ficam numa pasta NOSSA. No /tmp compartilhado
 * do servidor, a limpeza automatica de QUALQUER outro site apaga arquivo
 * de sessao pelo tempo dele, nao pelo nosso - por isso a sessao caia mesmo
 * com o tempo aumentado.
 * --------------------------------------------------------------- */
define('SESSAO_DURACAO', 60 * 60 * 24 * 30); // 30 dias

$pastaSessoes = BASE_PATH . '/storage/sessions';
if (!is_dir($pastaSessoes)) {
    @mkdir($pastaSessoes, 0700, true);
}
if (is_dir($pastaSessoes) && is_writable($pastaSessoes)) {
    session_save_path($pastaSessoes);
}

ini_set('session.gc_maxlifetime', (string)SESSAO_DURACAO);
ini_set('session.cookie_lifetime', (string)SESSAO_DURACAO);

// Timezone Maceio
date_default_timezone_set('America/Maceio');

// Modo debug (trocar para false em producao)
define('DEBUG', true);

if (DEBUG) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ---------------------------------------------------------------
// Aba "Versoes": prestacao de contas do desenvolvedor. Nao basta ser
// master - e visivel somente para a conta do proprio dev (@alequizao),
// identificada pelo login/email abaixo.
// ---------------------------------------------------------------
define('DEV_LOGIN', 'alequizao');

function ehDev(?array $user): bool
{
    if (!$user) {
        return false;
    }
    return strcasecmp(trim((string)($user['email'] ?? '')), DEV_LOGIN) === 0;
}
