<?php

namespace App\Console\Commands;

use App\Models\Election;
use App\Services\Tse\TseImporterService;
use Illuminate\Console\Command;

class TseImportTotalsCommand extends Command
{
    protected $signature   = 'tse:totals {election? : ID da eleição} {--all : Roda para todas as eleições ativas}';
    protected $description = 'Importa os totais agregados do TSE (nacional/estadual/municipal).';

    public function handle(): int
    {
        $elections = $this->option('all')
            ? Election::active()->get()
            : Election::where('id', $this->argument('election') ?? 1)->get();

        if ($elections->isEmpty()) {
            $this->error('Nenhuma eleição encontrada.');
            return self::FAILURE;
        }

        foreach ($elections as $e) {
            $this->info("Importando totais da eleição #{$e->id} ({$e->name})…");
            TseImporterService::makeFor($e)->importTotals($e);
        }

        $this->info('OK');
        return self::SUCCESS;
    }
}
