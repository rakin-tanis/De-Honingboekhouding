<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CsvService;
use App\Services\HarvestService;
use App\Services\TemplateService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('honey:import {files* : One or more CSV files to import}')]
#[Description('Import harvest data from CSV files into the database')]
class ImportHarvestsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(
        CsvService $csvService,
        TemplateService $templateService,
        HarvestService $harvestService
    ): int {
        $files = $this->argument('files');
        $hasErrors = false;
        $totalRows = 0;
        $totalInserted = 0;
        $errorDetails = [];
        $seen = [];

        foreach ($files as $file) {
            if (! file_exists($file) || ! is_readable($file)) {
                $this->error("File not found or not readable: {$file}");
                $hasErrors = true;

                continue;
            }

            $this->info("Processing: {$file}");

            $headers = $csvService->readHeaders($file);
            $template = $templateService->detectTemplate($headers);

            if ($template === null) {
                $this->error("Template not found for the file: {$file}");
                $hasErrors = true;

                continue;
            }

            $content = $csvService->read($file);
            $fileName = basename($file);

            try {

                [
                    'total' => $total,
                    'inserted' => $inserted,
                    'errors' => $errors,
                ] = $harvestService->import($content, $template, $fileName, $seen);
            } catch (RuntimeException $e) {
                $this->error("{$fileName}: {$e->getMessage()}");

                continue;
            }

            $totalRows += $total;
            $totalInserted += $inserted;
            $errorDetails = [...$errorDetails, ...$errors];
        }

        $this->report($totalRows, $totalInserted, $errorDetails);

        if ($hasErrors) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function report(int $totalRows, int $totalInserted, array $errorDetails): void
    {
        $this->info('Harvest Import Results');
        $this->newLine();

        $this->comment('Total: '.$totalRows.' record'.($totalRows > 1 ? 's' : '').'.');
        $this->comment($totalInserted.' harvest'.($totalInserted > 1 ? 's' : '').' successfully imported.');

        $this->newLine();
        $errorCount = count($errorDetails);
        if ($errorCount > 0) {
            $this->info('Error Details('.$errorCount.'):');
            $data = collect($errorDetails)
                ->sortBy([
                    ['file', 'asc'],
                    ['line', 'asc'],
                ])
                ->take(20)
                ->map(fn ($e) => $e->toArray())
                ->all();
            $this->table(['File', 'Line', 'Error Message'], $data);
            if ($errorCount > 20) {
                $rest = $errorCount - 20;
                $this->info(" + {$rest} more");
            }
        }
    }
}
