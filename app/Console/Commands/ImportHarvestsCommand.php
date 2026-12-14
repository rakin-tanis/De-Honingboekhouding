<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\CsvService;
use App\Services\HarvestNormalizerService;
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
        HarvestNormalizerService $harvestNormalizeService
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

            $ok = 0;
            $rejected = 0;
            $data = [];
            foreach ($content as $line => $row) {
                $mappedRow = $templateService->map($template, $row);
                try {
                    $harvest = $harvestNormalizeService->normalize($mappedRow);
                    $ok++;
                } catch (InvalidArgumentException $e) {
                    $rejected++;
                    $errors[] = ['file' => basename($file), 'line' => $line - 1, 'msg' => $e->getMessage()];
                }
                $data[] = $harvest->toArray();
            }

            $this->info('Harvest Import Results');
            $this->table(['Date', 'Member', 'Apiary', 'Colony', 'Weight(g)', 'Nectar', 'Quality', 'Notes'], $data);
            $this->newLine();

            if ($ok > 0) {
                $this->comment('Total: ' . $ok . ' harvests imported.');
            }
            if ($rejected > 0) {
                $this->comment('Total: ' . $rejected . ' rejected' . ($rejected > 1 ? 's.' : '.'));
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
