<?php

namespace App\Jobs;

use App\Models\Election;
use App\Services\Tse\TseImporterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ImportTseMetadataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 1200;

    public function __construct(public int $electionId) {}

    public function handle(): void
    {
        $election = Election::findOrFail($this->electionId);
        TseImporterService::makeFor($election)->importMetadata();
    }
}
