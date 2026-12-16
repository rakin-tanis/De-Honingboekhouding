<?php

namespace App\Console\Commands;

use App\Services\HarvestService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('honey:report {--year= : Year for top colonies and missing members (default: latest year in data)}')]
#[Description('Reports the total annual yield per apiary; the top 5 highest-performing colonies for a selected year; members who have not yet submitted any data this season.')]
class ReportCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(HarvestService $harvestService)
    {
        $year = $this->option('year');
        if ($year === null) {
            $year = $harvestService->latestYear();
            if ($year === null) {
                $this->error('There is no record. You must import a csv document first.');

                Command::FAILURE;
            }
        }
        if (ctype_digit($year) !== 4) {
            $this->error('Enter a year, please.');

            Command::FAILURE;
        }

        $totalHarvestWeightPerApiaryPerYear = $harvestService->getTotalHarvestWeightPerApiaryPerYear();
        $this->info('De totale opbrengst per bijenstand per jaar');
        $this->table(['Jaar', 'Bijenstand', 'Gewicht(kg)'], $totalHarvestWeightPerApiaryPerYear);

        $this->newLine();

        $topColonies = $harvestService->topColonies($year);
        $this->info("De top 5 best presterende volken van {$year}");
        $this->table(['Member', 'Volk', 'Aantal Oogsten', 'Gewicht(kg)'], $topColonies);
    }
}
