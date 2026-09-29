<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Services\Tse\TseImporterService;
use Illuminate\Console\Command;

class TseImportCandidatesCommand extends Command
{
    protected $signature   = 'tse:candidates {election? : ID da eleição}';
    protected $description = 'Importa candidatos do TSE (todos os cargos x todas as UFs).';

    public function handle(): int
    {
        $e = Election::findOrFail($this->argument('election') ?? Election::active()->value('id'));
        $this->info("Candidatos → eleição #{$e->id}");
        TseImporterService::makeFor($e)->importCandidates($e);
        $this->info('OK');
        return self::SUCCESS;
    }
}
