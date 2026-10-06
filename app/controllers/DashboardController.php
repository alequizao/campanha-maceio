<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/DashboardController.php
 * --------------------------------------------------------------
 * Pagina inicial com indicadores de campanha.
 * --------------------------------------------------------------
 */

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->requerAutenticacao();

        // admin_eleitores nao tem acesso ao dashboard - redireciona p/ eleitores
        if ($user['tipo'] === 'admin_eleitores') {
            $this->redirect('/eleitores');
        }

        $stats = (new Eleitor())->estatisticas($user);

        $this->view('dashboard/index', [
            'usuario' => $user,
            'stats'   => $stats,
            'equipe'  => $this->totaisEquipe($user),
            'apuracao'=> (new ApuracaoController())->dadosPainel($user),
        ]);
    }

    /**
     * Totais de equipe e base para os cards do topo, no mesmo recorte de
     * hierarquia do resto do painel: coordenador ve so os fiscais dele e os
     * eleitores deles; fiscal ve so os proprios eleitores.
     */
    private function totaisEquipe(array $user): array
    {
        $db  = Database::getInstance();
        $uid = (int)$user['id'];
        $t   = ['coord' => [0, 0], 'fiscal' => [0, 0], 'eleitor' => [0, 0], 'escopo' => $user['tipo']];

        // [ativos, inativos]
        $par = function (string $sql, array $p) use ($db): array {
            $st = $db->prepare($sql);
            $st->execute($p);
            $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            return [(int)($r['ativos'] ?? 0), (int)($r['inativos'] ?? 0)];
        };
        $cols = "SUM(ativo = 1) AS ativos, SUM(ativo = 0) AS inativos";

        if ($user['tipo'] === 'coordenador') {
            $t['fiscal']  = $par("SELECT $cols FROM usuarios WHERE tipo = 'fiscal' AND delegado_id = ?", [$uid]);
            $t['eleitor'] = $par("SELECT SUM(e.ativo = 1) AS ativos, SUM(e.ativo = 0) AS inativos FROM eleitores e
                                  INNER JOIN usuarios l ON l.id = e.lideranca_id WHERE l.delegado_id = ?", [$uid]);
        } elseif ($user['tipo'] === 'fiscal') {
            $t['eleitor'] = $par("SELECT $cols FROM eleitores WHERE lideranca_id = ?", [$uid]);
        } else {
            $t['coord']   = $par("SELECT $cols FROM usuarios WHERE tipo = 'coordenador'", []);
            $t['fiscal']  = $par("SELECT $cols FROM usuarios WHERE tipo = 'fiscal'", []);
            $t['eleitor'] = $par("SELECT SUM(e.ativo = 1) AS ativos, SUM(e.ativo = 0) AS inativos FROM eleitores e
                                  INNER JOIN usuarios l ON l.id = e.lideranca_id", []);
        }
        return $t;
    }
}
