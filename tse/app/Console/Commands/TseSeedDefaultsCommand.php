<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Models\Office;
use App\Models\State;
use Illuminate\Console\Command;

class TseSeedDefaultsCommand extends Command
{
    protected $signature   = 'tse:seed-defaults';
    protected $description = 'Cria a eleição padrão (configurada no .env) + cargos + 27 UFs.';

    public function handle(): int
    {
        $year = (int) env('TSE_DEFAULT_ANO', 2024);
        $code = (string) env('TSE_DEFAULT_ELEICAO', '619');

        $e = Election::updateOrCreate(
            ['tse_code' => $code],
            ['year' => $year, 'name' => "Eleição {$year} (cód. {$code})", 'is_active' => true]
        );

        $this->info("Eleição #{$e->id} pronta.");

        $offices = [
            ['1','Presidente','federal',1],
            ['3','Governador','state',2],
            ['5','Senador','state',3],
            ['6','Deputado Federal','state',4],
            ['7','Deputado Estadual','state',5],
            ['11','Prefeito','city',6],
            ['13','Vereador','city',7],
        ];
        foreach ($offices as [$c,$n,$s,$o]) {
            Office::updateOrCreate(['tse_code'=>$c],['name'=>$n,'scope'=>$s,'display_order'=>$o]);
        }
        $this->info('Cargos criados.');

        $ufs = [
            ['AC','Acre','Norte'],['AL','Alagoas','Nordeste'],['AP','Amapá','Norte'],
            ['AM','Amazonas','Norte'],['BA','Bahia','Nordeste'],['CE','Ceará','Nordeste'],
            ['DF','Distrito Federal','Centro-Oeste'],['ES','Espírito Santo','Sudeste'],
            ['GO','Goiás','Centro-Oeste'],['MA','Maranhão','Nordeste'],
            ['MT','Mato Grosso','Centro-Oeste'],['MS','Mato Grosso do Sul','Centro-Oeste'],
            ['MG','Minas Gerais','Sudeste'],['PA','Pará','Norte'],['PB','Paraíba','Nordeste'],
            ['PR','Paraná','Sul'],['PE','Pernambuco','Nordeste'],['PI','Piauí','Nordeste'],
            ['RJ','Rio de Janeiro','Sudeste'],['RN','Rio Grande do Norte','Nordeste'],
            ['RS','Rio Grande do Sul','Sul'],['RO','Rondônia','Norte'],['RR','Roraima','Norte'],
            ['SC','Santa Catarina','Sul'],['SP','São Paulo','Sudeste'],['SE','Sergipe','Nordeste'],
            ['TO','Tocantins','Norte'],['ZZ','Exterior','-'],
        ];
        foreach ($ufs as [$uf,$nome,$reg]) {
            State::updateOrCreate(['uf'=>$uf],['name'=>$nome,'region'=>$reg]);
        }
        $this->info('UFs criadas.');

        return self::SUCCESS;
    }
}
