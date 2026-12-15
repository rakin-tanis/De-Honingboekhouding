<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\CsvService;
use App\Services\HarvestService;
use App\Services\TemplateService;
use InvalidArgumentException;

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

            [
                'data' => $data,
                'total' => $total,
                'ok' => $ok,
                'inserted' => $inserted,
                'ignored' => $ignored,
                'rejected' => $rejected,
                'errors' => $errors,
            ] = $harvestService->import($content, $template, $file);

            $this->info('Harvest Import Results');
            $this->table(['Date', 'Member', 'Apiary', 'Colony', 'Weight(g)', 'Nectar', 'Quality', 'Notes'], $data);
            $this->newLine();

            $this->comment('Total: ' . $total . ' record.');
            if ($inserted > 0) {
                $this->comment($inserted . ' harvest' . ($inserted > 1 ? 's' : '') . ' successfully imported.');
            }
            if ($rejected > 0) {
                $this->comment($rejected . ' rejected' . ($rejected > 1 ? 's.' : '.'));
                $this->info('Errors:');
                $this->table(['File', 'Line', 'Error Message'], $errors);
            }
        }

        if ($hasErrors) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
