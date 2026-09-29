<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Services\Tse\TseImporterService;
use Illuminate\Console\Command;

class TseImportMetadataCommand extends Command
{
    protected $signature   = 'tse:metadata {election? : ID da eleição}';
    protected $description = 'Importa metadados do TSE (UFs, municípios, partidos, cargos).';

    public function handle(): int
    {
        $e = Election::findOrFail($this->argument('election') ?? Election::active()->value('id'));
        $this->info("Metadados → eleição #{$e->id}");
        TseImporterService::makeFor($e)->importMetadata();
        $this->info('OK');
        return self::SUCCESS;
    }
}
