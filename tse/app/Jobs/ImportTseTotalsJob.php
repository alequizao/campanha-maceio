<?php

namespace App\Jobs;

use App\Models\Election;
use App\Services\Tse\TseImporterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ImportTseTotalsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $backoff = 5;
    public int $timeout = 600;

    public function __construct(public int $electionId) {}

    public function handle(): void
    {
        $election = Election::findOrFail($this->electionId);
        TseImporterService::makeFor($election)->importTotals($election);
    }

    public function uniqueId(): string { return 'tse-totals-' . $this->electionId; }
}
