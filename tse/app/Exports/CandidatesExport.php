<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CandidatesExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private Builder $query) {}

    public function query() { return $this->query; }

    public function headings(): array
    {
        return ['ID','Número','Nome Urna','Nome Completo','Partido','Cargo','UF','Cidade','Eleito'];
    }

    public function map($c): array
    {
        return [
            $c->id, $c->number, $c->ballot_name, $c->legal_name,
            optional($c->party)->abbreviation,
            optional($c->office)->name,
            optional($c->state)->uf,
            optional($c->city)->name,
            $c->is_elected ? 'Sim' : 'Não',
        ];
    }
}
