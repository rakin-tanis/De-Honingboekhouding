<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\CsvService;
use App\Services\HarvestService;
use App\Services\TemplateService;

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
        $totalRejected = 0;
        $totalErrors = [];
        $seen = [];

        foreach ($files as $file) {
            if (!file_exists($file) || !is_readable($file)) {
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

            [
                'total' => $total,
                'inserted' => $inserted,
                'rejected' => $rejected,
                'errors' => $errors,
            ] = $harvestService->import($content, $template, $fileName, $seen);

            $totalRows += $total;
            $totalInserted += $inserted;
            $totalRejected += $rejected;
            $totalErrors = [...$totalErrors, ...$errors];
        }

        $duplicates = collect($seen)
            ->filter(fn($records) => count($records) > 1)
            ->map(function ($records) {
                $message = count($records) - 1 . ' duplicates record detected: ' . collect($records)
                    ->filter(fn($_, $key) => $key !== 0)
                    ->map(fn($record) => "{$record['file']}:{$record['line']}")
                    ->implode(', ');
                return [
                    'file' => $records[0]['file'],
                    'line' => $records[0]['line'],
                    'msg'  => $message,
                ];
            })
            ->values()
            ->all();

        foreach ($duplicates as $dup) {
            $totalErrors[] = $dup;
        }

        $this->info('Harvest Import Results');
        $this->newLine();

        $this->comment('Total: ' . $totalRows . ' record' . ($totalRows > 1 ? 's' : '') . '.');
        if ($totalInserted > 0) {
            $this->comment($totalInserted . ' harvest' . ($totalInserted > 1 ? 's' : '') . ' successfully imported.');
        }
        if ($totalRejected > 0) {
            $this->comment($totalRejected . ' rejected' . ($totalRejected > 1 ? 's.' : '.'));
        }

        $this->newLine();
        if ($totalErrors > 0) {
            $this->info('Error Details(' . count($totalErrors) . '):');
            $this->table(['File', 'Line', 'Error Message'], collect($totalErrors)->take(20)->all());
            if ($totalErrors > 20) {
                $this->info('+' . count($totalErrors) - 20 . ' more');
            }
        }

        if ($hasErrors) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
