<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Import\CsvReader;
use App\Import\CsvTemplateDetector;

#[Signature('honey:import {files* : One or more CSV files to import}')]
#[Description('Import harvest data from CSV files into the database')]
class ImportHarvestsCommand extends Command
{

    /**
     * Execute the console command.
     */
    public function handle(
        CsvReader $csvReader,
        CsvTemplateDetector $detector
    ): int {
        $files = $this->argument('files');
        $hasErrors = false;

        foreach ($files as $file) {
            if (!file_exists($file) || !is_readable($file)) {
                $this->error("File not found or not readable: {$file}");
                $hasErrors = true;
                continue;
            }

            $this->info("Successfully imported data from: {$file}");

            $headers = $csvReader->readHeaders($file);
            $format = $detector->detect($headers);
            dump($format);

        }

        if ($hasErrors) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
