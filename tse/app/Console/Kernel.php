<?php

namespace App\Console;

use App\Jobs\ImportTseCandidatesJob;
use App\Jobs\ImportTseMetadataJob;
use App\Jobs\ImportTseTotalsJob;
use App\Models\Election;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\TseImportMetadataCommand::class,
        \App\Console\Commands\TseImportCandidatesCommand::class,
        \App\Console\Commands\TseImportTotalsCommand::class,
        \App\Console\Commands\TseSeedDefaultsCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        // A cada 30s durante apuração: re-busca totais
        $schedule->call(function () {
            foreach (Election::active()->get() as $election) {
                ImportTseTotalsJob::dispatch($election->id)->onQueue('totals');
            }
        })->everyThirtySeconds()->name('tse.totals.tick')->withoutOverlapping();

        // A cada 5min: candidatos
        $schedule->call(function () {
            foreach (Election::active()->get() as $election) {
                ImportTseCandidatesJob::dispatch($election->id)->onQueue('candidates');
            }
        })->everyFiveMinutes()->name('tse.candidates.tick')->withoutOverlapping();

        // A cada hora: metadados (UFs, municípios, partidos raramente mudam)
        $schedule->call(function () {
            foreach (Election::active()->get() as $election) {
                ImportTseMetadataJob::dispatch($election->id)->onQueue('metadata');
            }
        })->hourly()->name('tse.metadata.tick')->withoutOverlapping();

        // Limpa logs antigos
        $schedule->command('telescope:prune --hours=72')->daily();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
