<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CsvService;
use App\Services\HarvestService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('honey:export {path=storage/app/exports/harvests.csv : Output file} {--force : Overwrite if exists}')]
#[Description('Export all honey harvest records to a CSV file')]
class ExportHarvestsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CsvService $csvService, HarvestService $harvestService): int
    {
        $path = $this->argument('path');
        $force = $this->option('force');

        if (file_exists($path) && ! $force) {
            $this->error("File already exists: {$path}");

            return Command::FAILURE;
        }

        try {
            $rows = $harvestService->export();
            $count = $csvService->write($path, $rows);

            $this->info("{$count} harvests exported to {$path}");

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        }
    }
}
