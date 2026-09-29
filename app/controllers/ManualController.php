<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/ManualController.php
 * --------------------------------------------------------------
 * MANUAL DO SISTEMA, dentro do proprio sistema.
 *
 * REGRA CENTRAL: cada pessoa le APENAS o que ela pode fazer.
 * Um fiscal nao precisa (nem deve) ler como se reativa um eleitor ou como
 * se troca a rodada de pesquisa - isso so gera pedido de coisa que ele nao
 * tem permissao para fazer. Por isso todo capitulo declara os perfis a que
 * pertence e a montagem e feita aqui no servidor: o texto que nao e do
 * perfil nem chega ao navegador.
 *
 * A supervisao e o master tem o seletor "ver como", para conferir
 * exatamente o que cada equipe esta lendo antes de cobrar treinamento.
 * --------------------------------------------------------------
 */

class ManualController extends Controller
{
    /** Perfis existentes, na ordem da hierarquia. */
    public const PERFIS = [
        'fiscal'          => 'Fiscal',
        'coordenador'     => 'Coordenador',
        'admin_eleitores' => 'Admin de eleitores',
        'supervisao'      => 'Supervisão',
        'master'          => 'Master (suporte)',
    ];

    public function index(): void
    {
        $user = $this->requerAutenticacao();

        // "Ver como": so quem enxerga tudo pode simular outro perfil, e isso
        // muda APENAS a leitura do manual - nunca a permissao real.
        $perfil = $user['tipo'];
        if (eh_supervisao($user) && !empty($_GET['ver_como'])
            && isset(self::PERFIS[$_GET['ver_como']])) {
            $perfil = $_GET['ver_como'];
        }

        $capitulos = array_values(array_filter(
            $this->capitulos(),
            fn($c) => in_array($perfil, $c['perfis'], true)
        ));

        $this->view('manual/index', [
            'usuario'    => $user,
            'perfil'     => $perfil,
            'perfil_rot' => self::PERFIS[$perfil] ?? $perfil,
            'simulando'  => $perfil !== $user['tipo'],
            'pode_simular' => eh_supervisao($user),
            'perfis'     => self::PERFIS,
            'capitulos'  => $capitulos,
            'gerado_em'  => date('d/m/Y'),
        ]);
    }

    /**
     * O manual inteiro.
     *
     * Cada capitulo:
     *   id      - ancora do indice
     *   titulo  - como aparece no sumario
     *   icone   - Font Awesome
     *   perfis  - quem enxerga este capitulo
     *   arquivo - partial em app/views/manual/capitulos/
     */
    private function capitulos(): array
    {
        $todos = array_keys(self::PERFIS);
        $gestao = ['coordenador', 'supervisao', 'master', 'admin_eleitores'];
        $chefia = ['supervisao', 'master'];

        return [
            ['id'=>'inicio',    'titulo'=>'O que é este sistema',            'icone'=>'fa-circle-info',        'perfis'=>$todos,  'arquivo'=>'inicio'],
            ['id'=>'perfis',    'titulo'=>'Quem faz o quê',                  'icone'=>'fa-users-gear',         'perfis'=>$todos,  'arquivo'=>'perfis'],
            ['id'=>'acesso',    'titulo'=>'Entrar e instalar no celular',    'icone'=>'fa-mobile-screen',      'perfis'=>$todos,  'arquivo'=>'acesso'],
            ['id'=>'rodadas',   'titulo'=>'Rodadas de pesquisa',             'icone'=>'fa-layer-group',        'perfis'=>$todos,  'arquivo'=>'rodadas'],
            ['id'=>'cadastro',  'titulo'=>'Cadastrar um eleitor',            'icone'=>'fa-user-plus',          'perfis'=>$todos,  'arquivo'=>'cadastro'],
            ['id'=>'painel',    'titulo'=>'Ligar para as pessoas',           'icone'=>'fa-phone-volume',       'perfis'=>$todos,  'arquivo'=>'painel'],
            ['id'=>'excluir',   'titulo'=>'Excluir da lista (com motivo)',   'icone'=>'fa-user-slash',         'perfis'=>$todos,  'arquivo'=>'excluir'],
            ['id'=>'excluidos', 'titulo'=>'A tela de Excluídos',             'icone'=>'fa-clock-rotate-left',  'perfis'=>$gestao, 'arquivo'=>'excluidos'],
            ['id'=>'bloqueios', 'titulo'=>'Lista de bloqueio',               'icone'=>'fa-ban',                'perfis'=>$chefia, 'arquivo'=>'bloqueios'],
            ['id'=>'usuarios',  'titulo'=>'Equipe: fiscais e coordenadores', 'icone'=>'fa-user-gear',          'perfis'=>$gestao, 'arquivo'=>'usuarios'],
            ['id'=>'relatorios','titulo'=>'Relatórios',                      'icone'=>'fa-chart-line',         'perfis'=>$gestao, 'arquivo'=>'relatorios'],
            ['id'=>'duvidas',   'titulo'=>'Perguntas frequentes',            'icone'=>'fa-circle-question',    'perfis'=>$todos,  'arquivo'=>'duvidas'],
            ['id'=>'privacidade','titulo'=>'Privacidade e responsabilidade', 'icone'=>'fa-shield-halved',      'perfis'=>$todos,  'arquivo'=>'privacidade'],
        ];
    }
}
