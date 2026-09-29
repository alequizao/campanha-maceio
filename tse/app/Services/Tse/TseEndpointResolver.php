<?php

namespace App\Services\Tse;

/**
 * Resolve URLs dos arquivos JSON públicos do TSE.
 *
 * Formato base observado em produção:
 *   {base}/ele{ano}/{cod_eleicao}/dados-simplificados/{uf}/{arquivo}.json
 *   {base}/ele{ano}/{cod_eleicao}/dados/{uf}/{arquivo}.json
 *
 * Os nomes de arquivo seguem padrões como:
 *   {uf}-c{cargo:04d}-e{eleicao:06d}-{cod_municipio:05d}-u.json   (resultado por município)
 *   {uf}-c{cargo:04d}-e{eleicao:06d}-u.json                       (resultado estadual/federal)
 *   {uf}-p{cargo:06d}-e{eleicao:06d}-r.json                       (resumo do estado)
 *   ele-c{cargo:04d}-e{eleicao:06d}.json                          (cargo no nível federal)
 *
 * IMPORTANTE: o TSE altera nomes de pastas/arquivos entre eleições.
 * Mantenha esta classe como única fonte de verdade — basta atualizar
 * os métodos abaixo quando a URL mudar.
 */
class TseEndpointResolver
{
    private string $baseUrl;
    private int    $year;
    private string $electionCode;

    public function __construct(string $baseUrl, int $year, string $electionCode)
    {
        $this->baseUrl      = rtrim($baseUrl, '/');
        $this->year         = $year;
        $this->electionCode = $electionCode;
    }

    /** Diretório base para uma eleição. */
    public function dataRoot(string $variant = 'dados-simplificados'): string
    {
        return sprintf('%s/ele%d/%s/%s', $this->baseUrl, $this->year, $this->electionCode, $variant);
    }

    /** Cabeçalho da eleição (lista cargos, partidos, etc.) */
    public function commonHeader(string $variant = 'dados-simplificados'): string
    {
        // arquivo central com metadados gerais da eleição
        return $this->dataRoot($variant) . '/ele-c0000-e' . $this->pad6($this->electionCode) . '-i.json';
    }

    /** Lista de UFs / federação. */
    public function statesIndex(string $variant = 'dados-simplificados'): string
    {
        return $this->dataRoot($variant) . '/ele-uf-e' . $this->pad6($this->electionCode) . '.json';
    }

    /** Lista de municípios de uma UF. */
    public function citiesIndex(string $uf, string $variant = 'dados-simplificados'): string
    {
        $uf = strtolower($uf);
        return $this->dataRoot($variant) . "/{$uf}/{$uf}-p000400-e" . $this->pad6($this->electionCode) . '-mun.json';
    }

    /** Resultado consolidado de um cargo no nível nacional. */
    public function nationalResult(string $officeCode, string $variant = 'dados-simplificados'): string
    {
        $cargo = $this->pad4($officeCode);
        $ele   = $this->pad6($this->electionCode);
        return $this->dataRoot($variant) . "/br/br-c{$cargo}-e{$ele}-u.json";
    }

    /** Resultado consolidado de um cargo no nível estadual. */
    public function stateResult(string $uf, string $officeCode, string $variant = 'dados-simplificados'): string
    {
        $uf    = strtolower($uf);
        $cargo = $this->pad4($officeCode);
        $ele   = $this->pad6($this->electionCode);
        return $this->dataRoot($variant) . "/{$uf}/{$uf}-c{$cargo}-e{$ele}-u.json";
    }

    /** Resultado consolidado de um cargo num município. */
    public function cityResult(string $uf, string $cityTseCode, string $officeCode, string $variant = 'dados-simplificados'): string
    {
        $uf    = strtolower($uf);
        $cargo = $this->pad4($officeCode);
        $ele   = $this->pad6($this->electionCode);
        $mun   = str_pad($cityTseCode, 5, '0', STR_PAD_LEFT);
        return $this->dataRoot($variant) . "/{$uf}/{$uf}-c{$cargo}-e{$ele}-{$mun}-u.json";
    }

    /** Lista de candidatos de um cargo. */
    public function candidatesByOffice(string $uf, string $officeCode, string $variant = 'dados-simplificados'): string
    {
        $uf    = strtolower($uf);
        $cargo = $this->pad4($officeCode);
        $ele   = $this->pad6($this->electionCode);
        return $this->dataRoot($variant) . "/{$uf}/{$uf}-c{$cargo}-e{$ele}-cand.json";
    }

    /** Foto do candidato. Atenção: regras de pastas mudam por ciclo eleitoral. */
    public function candidatePhoto(string $uf, string $sqCandidato, ?int $year = null): string
    {
        $uf   = strtoupper($uf);
        $year = $year ?? $this->year;
        return sprintf('%s/ele%d/%s/fotos/%s/%s.jpg',
            $this->baseUrl, $year, $this->electionCode, $uf, $sqCandidato);
    }

    /** Boletim de Urna em PDF para uma seção específica. */
    public function ballotBoxBulletin(string $uf, string $cityTseCode, string $zone, string $section): string
    {
        $uf  = strtolower($uf);
        $mun = str_pad($cityTseCode, 5, '0', STR_PAD_LEFT);
        $z   = str_pad($zone, 4, '0', STR_PAD_LEFT);
        $s   = str_pad($section, 4, '0', STR_PAD_LEFT);
        return sprintf('%s/ele%d/%s/dados/%s/%s/%s/%s/p000407-%s-m%s-z%s-s%s-aux.json',
            $this->baseUrl, $this->year, $this->electionCode, $uf, $mun, $z, $s, $uf, $mun, $z, $s);
    }

    /** Lista de cargos disponíveis em uma UF. */
    public function officesByState(string $uf, string $variant = 'dados-simplificados'): string
    {
        $uf = strtolower($uf);
        return $this->dataRoot($variant) . "/{$uf}/{$uf}-e" . $this->pad6($this->electionCode) . '-i.json';
    }

    private function pad4($v): string { return str_pad((string)$v, 4, '0', STR_PAD_LEFT); }
    private function pad6($v): string { return str_pad((string)$v, 6, '0', STR_PAD_LEFT); }
}
