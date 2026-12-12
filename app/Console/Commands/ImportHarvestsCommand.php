<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\CsvService;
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
        TemplateService $templateService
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

            $data = [];
            foreach ($content as $row) {
                $mapped = $template->map($row);
                $data[] = $mapped;
            }
            dump($data[0]);
        }

        if ($hasErrors) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
