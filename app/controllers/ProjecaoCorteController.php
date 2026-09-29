<?php
/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * app/controllers/ProjecaoCorteController.php
 * --------------------------------------------------------------
 * PROJECAO DE CORTE - planejamento (so leitura, nao grava nada).
 *
 * Pergunta que a tela responde: "se cada fiscal ficar com no maximo
 * LIMITE eleitores (padrao 15), quantos eleitores cada coordenador
 * precisa cortar?"
 *
 *  - Meta da base  = LIMITE x fiscais ativos (dos coordenadores na conta)
 *  - Corte total   = eleitores ativos - meta
 *  - Criterio "proporcional" (padrao): o corte total e dividido entre os
 *    coordenadores na mesma proporcao dos eleitores de cada um - todos
 *    cortam o mesmo percentual da propria base (maiores restos, para a
 *    soma bater exato).
 *  - Criterio "teto": cada fiscal corta so o que passa do limite.
 *  - Criterio "fixo": tira a mesma quantidade (padrao 10) de cada fiscal;
 *    quem tem menos que isso fica com zero.
 *
 * Dentro de cada coordenador o corte cai primeiro nos fiscais com mais
 * eleitores (nivelamento por cima), para aproximar todos do limite.
 * --------------------------------------------------------------
 */

class ProjecaoCorteController extends Controller
{
    /** Coordenadores que nunca entram na conta (pedido do cliente). */
    private const EXCLUIDOS_FIXOS = [20]; // odilene da Silva Santos

    public function index(): void
    {
        $user = $this->requerTipo(['supervisao','coordenador','master']);
        $pdo  = Database::getInstance();

        $limite   = (int)($_GET['limite'] ?? 15);
        if ($limite < 1 || $limite > 100) { $limite = 15; }
        $criterio = $_GET['criterio'] ?? '';
        if (!in_array($criterio, ['proporcional','teto','fixo'], true)) { $criterio = 'proporcional'; }
        // "Tirar de cada fiscal" pode ficar em branco: a alternativa fica desligada.
        $tirar = trim((string)($_GET['tirar'] ?? ''));
        $tirar = ctype_digit($tirar) && (int)$tirar >= 1 && (int)$tirar <= 100 ? (int)$tirar : null;
        if ($criterio === 'fixo' && $tirar === null) { $criterio = 'proporcional'; }

        // Fiscais ativos + eleitores ativos, agrupados por coordenador ativo.
        $rows = $pdo->query(
            "SELECT c.id AS coord_id, c.nome AS coord_nome,
                    f.id AS fiscal_id, f.nome AS fiscal_nome, f.telefone,
                    COUNT(e.id) AS eleitores
               FROM usuarios f
               JOIN usuarios c ON c.id = f.delegado_id AND c.tipo = 'coordenador' AND c.ativo = 1
               LEFT JOIN eleitores e ON e.lideranca_id = f.id AND e.ativo = 1
              WHERE f.tipo = 'fiscal' AND f.ativo = 1
              GROUP BY f.id
              ORDER BY c.nome, eleitores DESC, f.nome"
        )->fetchAll(PDO::FETCH_ASSOC);

        $todos = [];
        foreach ($rows as $r) {
            $cid = (int)$r['coord_id'];
            if (in_array($cid, self::EXCLUIDOS_FIXOS, true)) { continue; }
            if (!isset($todos[$cid])) {
                $todos[$cid] = ['id' => $cid, 'nome' => $r['coord_nome'], 'fiscais' => [], 'eleitores' => 0];
            }
            $todos[$cid]['fiscais'][] = [
                'id' => (int)$r['fiscal_id'], 'nome' => $r['fiscal_nome'],
                'telefone' => $r['telefone'], 'atual' => (int)$r['eleitores'],
            ];
            $todos[$cid]['eleitores'] += (int)$r['eleitores'];
        }

        // Quem entra na conta: por padrao todos; a tela permite desmarcar.
        $fora = array_map('intval', (array)($_GET['fora'] ?? []));
        $coords = array_filter($todos, fn($c) => !in_array($c['id'], $fora, true));

        $totE = array_sum(array_column($coords, 'eleitores'));
        $totF = array_sum(array_map(fn($c) => count($c['fiscais']), $coords));
        $meta = $limite * $totF;

        // Corte de cada coordenador no criterio escolhido.
        [$coords, $corteTotal] = $this->calcular($coords, $criterio, $limite, $tirar, $totE, $meta);
        $pct = $totE > 0 ? $corteTotal / $totE : 0;

        // Quadro comparativo: as tres alternativas com os mesmos coordenadores.
        $comparativo = [];
        foreach (array_filter(['proporcional','teto', $tirar !== null ? 'fixo' : null]) as $alt) {
            [$cs, $ct] = $alt === $criterio ? [$coords, $corteTotal]
                                             : $this->calcular($coords, $alt, $limite, $tirar, $totE, $meta);
            $fis = array_merge(...array_values(array_map(fn($c) => $c['fiscais'], $cs ?: [['fiscais' => []]])));
            $comparativo[$alt] = [
                'corte'  => $ct,
                'pct'    => $totE ? $ct / $totE * 100 : 0,
                'fica'   => $totE - $ct,
                'media'  => $totF ? ($totE - $ct) / $totF : 0,
                'acima'  => count(array_filter($fis, fn($f) => $f['fica'] > $limite)),
                'zerados'=> count(array_filter($fis, fn($f) => $f['fica'] === 0 && $f['atual'] > 0)),
            ];
        }

        // Numeros derivados por coordenador.
        foreach ($coords as &$c) {
            $n = count($c['fiscais']);
            $c['qtd_fiscais']   = $n;
            $c['fica']          = $c['eleitores'] - $c['corte'];
            $c['media_atual']   = $n ? $c['eleitores'] / $n : 0;
            $c['media_depois']  = $n ? $c['fica'] / $n : 0;
            $c['pct_base']      = $totE ? $c['eleitores'] / $totE * 100 : 0;
            $c['pct_corte']     = $c['eleitores'] ? $c['corte'] / $c['eleitores'] * 100 : 0;
            $c['vagas']         = $limite * $n;
            $c['fiscais_neces'] = (int)ceil($c['fica'] / $limite);
            $c['saldo_fiscais'] = $n - $c['fiscais_neces']; // >0 sobra, <0 falta
            $c['acima_limite']  = count(array_filter($c['fiscais'], fn($f) => $f['fica'] > $limite));
        }
        unset($c);

        // Coordenador logado ve so a propria equipe (o % continua o da base toda).
        $visiveis = $coords;
        if ($user['tipo'] === 'coordenador') {
            $visiveis = array_filter($coords, fn($c) => $c['id'] === (int)$user['id']);
        }
        uasort($visiveis, fn($a, $b) => $b['eleitores'] <=> $a['eleitores']);

        $totais = [
            'eleitores' => $totE, 'fiscais' => $totF, 'coordenadores' => count($coords),
            'meta' => $meta, 'corte' => $corteTotal, 'pct' => $pct * 100,
            'fica' => $totE - $corteTotal,
            'media_atual' => $totF ? $totE / $totF : 0,
            'fiscais_acima' => array_sum(array_column($coords, 'acima_limite')),
        ];

        if (($_GET['formato'] ?? '') === 'csv') {
            $this->csv($visiveis, $limite, $criterio === 'fixo' ? 'menos ' . $tirar . ' por fiscal' : $criterio);
            return;
        }

        $this->view('projecao-corte/index', [
            'usuario'   => $user,
            'limite'    => $limite,
            'criterio'  => $criterio,
            'tirar'     => $tirar,
            'comparativo' => $comparativo,
            'coords'    => $visiveis,
            'todos'     => $todos,
            'fora'      => $fora,
            'totais'    => $totais,
            'gerado_em' => date('d/m/Y H:i'),
        ]);
    }

    /**
     * Aplica um criterio de corte. Devolve [coordenadores com 'corte' e
     * fiscais com 'corte'/'fica', corte total].
     */
    private function calcular(array $coords, string $criterio, int $limite, ?int $tirar, int $totE, int $meta): array
    {
        if ($criterio === 'proporcional') {
            $corteTotal = max(0, $totE - $meta);
            $pct = $totE > 0 ? $corteTotal / $totE : 0;
            $cortes = $this->maioresRestos(array_map(fn($c) => $c['eleitores'] * $pct, $coords), $corteTotal);
            foreach ($coords as $cid => &$c) {
                $c['corte']   = $cortes[$cid];
                $c['fiscais'] = $this->nivelar($c['fiscais'], $c['corte']);
            }
            unset($c);
        } else {
            foreach ($coords as &$c) {
                foreach ($c['fiscais'] as &$f) {
                    $f['corte'] = $criterio === 'fixo'
                        ? min($tirar, $f['atual'])
                        : max(0, $f['atual'] - $limite);
                    $f['fica']  = $f['atual'] - $f['corte'];
                }
                unset($f);
                $c['corte'] = array_sum(array_column($c['fiscais'], 'corte'));
            }
            unset($c);
            $corteTotal = array_sum(array_column($coords, 'corte'));
        }

        return [$coords, $corteTotal];
    }

    /**
     * Arredonda uma lista de cotas fracionarias para inteiros cuja soma
     * seja exatamente $total (metodo dos maiores restos).
     */
    private function maioresRestos(array $cotas, int $total): array
    {
        $res = []; $restos = [];
        foreach ($cotas as $k => $v) { $res[$k] = (int)floor($v); $restos[$k] = $v - floor($v); }
        $falta = $total - array_sum($res);
        arsort($restos);
        foreach (array_keys($restos) as $k) {
            if ($falta <= 0) { break; }
            $res[$k]++; $falta--;
        }
        return $res;
    }

    /**
     * Distribui $corte entre os fiscais tirando sempre de quem tem mais
     * (nivelamento por cima). Quem ja esta abaixo do nivel final nao perde nada.
     */
    private function nivelar(array $fiscais, int $corte): array
    {
        $atual = array_column($fiscais, 'atual');
        $corte = min($corte, array_sum($atual));
        if ($corte > 0) {
            // Nivel N: maior inteiro com sum(max(0, atual - N)) >= corte.
            $excesso = fn($n) => array_sum(array_map(fn($a) => max(0, $a - $n), $atual));
            $lo = 0; $hi = max($atual);
            while ($lo < $hi) {
                $mid = intdiv($lo + $hi + 1, 2);
                if ($excesso($mid) >= $corte) { $lo = $mid; } else { $hi = $mid - 1; }
            }
            $nivel = $lo;
            // Corta ate nivel+1 e distribui a diferenca 1 a 1 nos maiores.
            $sobra = $corte - $excesso($nivel + 1);
            foreach ($fiscais as &$f) { // ja vem em ordem decrescente
                $f['corte'] = max(0, $f['atual'] - ($nivel + 1));
                if ($sobra > 0 && $f['atual'] > $nivel) { $f['corte']++; $sobra--; }
            }
            unset($f);
        } else {
            foreach ($fiscais as &$f) { $f['corte'] = 0; }
            unset($f);
        }
        foreach ($fiscais as &$f) { $f['fica'] = $f['atual'] - $f['corte']; }
        unset($f);
        return $fiscais;
    }

    private function csv(array $coords, int $limite, string $criterio): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="projecao-corte-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Coordenador','Fiscal','Telefone','Eleitores hoje','Corte','Ficam',
                       'Acima de ' . $limite . '?', 'Criterio'], ';');
        foreach ($coords as $c) {
            foreach ($c['fiscais'] as $f) {
                fputcsv($out, [$c['nome'], $f['nome'], $f['telefone'] ?? '', $f['atual'], $f['corte'],
                               $f['fica'], $f['fica'] > $limite ? 'sim' : '', $criterio], ';');
            }
            fputcsv($out, [$c['nome'], 'TOTAL DO COORDENADOR', '', $c['eleitores'], $c['corte'], $c['fica'], '', ''], ';');
        }
        fclose($out);
    }
}
